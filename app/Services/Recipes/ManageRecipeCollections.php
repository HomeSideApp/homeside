<?php

namespace App\Services\Recipes;

use App\Jobs\DetachRecipesFromDeletedCollections;
use App\Jobs\ReconcileRecipeReferences;
use App\Models\RecipeCollection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Class ManageRecipeCollections
 *
 * This service manages the hierarchical recipe collections of a user, handling
 * creation, renaming, moving, deleting and path availability checks.
 */
final class ManageRecipeCollections
{
    public function create(
        User $owner,
        string $name,
        ?string $parentId,
        ?string $icon = null,
        ?UploadedFile $coverImage = null,
    ): RecipeCollection {
        $parent = $parentId !== null
            ? RecipeCollection::query()->where('owner_id', $owner->id)->whereKey($parentId)->firstOrFail()
            : null;
        $path = $parent !== null ? $parent->path.'/'.$name : $name;

        $this->ensurePathIsAvailable($owner, $path);

        return DB::transaction(function () use ($owner, $name, $parent, $icon, $coverImage, $path): RecipeCollection {
            $collection = RecipeCollection::create([
                'owner_id' => $owner->id,
                'parent_id' => $parent?->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'path' => $path,
                'icon' => $icon,
            ]);

            if ($coverImage !== null) {
                $collection->update([
                    'cover_image' => $this->storeCover($collection, $coverImage),
                ]);
            }

            return $collection->refresh();
        });
    }

    public function rename(RecipeCollection $collection, string $name): RecipeCollection
    {
        return $this->update($collection, ['name' => $name]);
    }

    /**
     * Update a collection, including a parent move when parent_id is present.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(RecipeCollection $collection, array $attributes): RecipeCollection
    {
        $owner = $collection->owner()->firstOrFail();
        $name = (string) $attributes['name'];
        $hasParent = array_key_exists('parent_id', $attributes);
        $parentId = $hasParent ? $attributes['parent_id'] : $collection->parent_id;
        $parentId = is_string($parentId) && $parentId !== '' ? $parentId : null;

        $parent = null;
        if ($parentId !== null) {
            if ($parentId === $collection->id) {
                throw $this->invalidParent();
            }

            $parent = RecipeCollection::query()
                ->where('owner_id', $owner->id)
                ->whereKey($parentId)
                ->first();

            if ($parent === null) {
                throw $this->invalidParent();
            }

            if ($parent->path === $collection->path || Str::startsWith((string) $parent->path, $collection->path.'/')) {
                throw $this->invalidParent();
            }
        }

        $newPath = $parent !== null ? $parent->path.'/'.$name : $name;
        $pathChanged = $newPath !== $collection->path;

        if ($pathChanged) {
            $this->ensurePathIsAvailable($owner, $newPath, $collection);
        }

        $iconProvided = array_key_exists('icon', $attributes);
        $coverImage = $attributes['cover_image'] ?? null;
        $coverImage = $coverImage instanceof UploadedFile ? $coverImage : null;
        $removeCover = (bool) ($attributes['remove_cover'] ?? false);

        $updatedCollection = DB::transaction(function () use (
            $collection,
            $name,
            $parentId,
            $newPath,
            $pathChanged,
            $iconProvided,
            $attributes,
            $coverImage,
            $removeCover,
        ): RecipeCollection {
            $oldPath = $collection->path;

            $values = [
                'name' => $name,
                'slug' => Str::slug($name),
                'parent_id' => $parentId,
                'path' => $newPath,
            ];

            if ($iconProvided) {
                $values['icon'] = $attributes['icon'];
            }

            if ($coverImage !== null) {
                $newCover = $this->storeCover($collection, $coverImage);
                $this->deleteStoredCover($collection->cover_image);
                $values['cover_image'] = $newCover;
            } elseif ($removeCover) {
                $this->deleteStoredCover($collection->cover_image);
                $values['cover_image'] = null;
            }

            $collection->update($values);

            if ($pathChanged) {
                RecipeCollection::query()
                    ->where('owner_id', $collection->owner_id)
                    ->where('path', 'like', $oldPath.'/%')
                    ->get()
                    ->each(function (RecipeCollection $descendant) use ($oldPath, $newPath): void {
                        $descendant->update([
                            'path' => $newPath.Str::after($descendant->path, $oldPath),
                        ]);
                    });
            }

            return $collection->refresh();
        });

        if ($pathChanged) {
            ReconcileRecipeReferences::dispatch()->afterCommit();
        }

        return $updatedCollection;
    }

    public function delete(RecipeCollection $collection): void
    {
        $collectionIds = RecipeCollection::query()
            ->where('owner_id', $collection->owner_id)
            ->where(function ($query) use ($collection): void {
                $query->whereKey($collection->id)
                    ->orWhere('path', 'like', $collection->path.'/%');
            })
            ->pluck('id')
            ->all();

        $collection->delete();

        DetachRecipesFromDeletedCollections::dispatch($collectionIds)->afterCommit();
        ReconcileRecipeReferences::dispatch()->afterCommit();
    }

    private function ensurePathIsAvailable(User $owner, string $path, ?RecipeCollection $except = null): void
    {
        $exists = RecipeCollection::query()
            ->where('owner_id', $owner->id)
            ->where('path', $path)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except?->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => __('app.validation.collection_name_exists'),
            ]);
        }
    }

    private function invalidParent(): ValidationException
    {
        return ValidationException::withMessages([
            'parent_id' => __('validation.exists', ['attribute' => 'parent_id']),
        ]);
    }

    private function storeCover(RecipeCollection $collection, UploadedFile $coverImage): string
    {
        $path = Image::fromUpload($coverImage)
            ->orient()
            ->scale(1024, 1024)
            ->toWebp()
            ->quality(80)
            ->store('collection-covers/'.$collection->id, 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store collection cover.');
        }

        return $path;
    }

    private function deleteStoredCover(?string $path): void
    {
        if (is_string($path) && $path !== '' && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
