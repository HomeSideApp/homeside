<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryCategoryData;
use App\Models\InventoryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Updates a global inventory category, keeping its slug unique and clearing the
 * translation key when an admin customizes a default category's name.
 */
final class UpdateInventoryCategory
{
    public function __construct(
        private readonly CreateInventoryCategory $creator,
    ) {}

    public function execute(InventoryCategory $category, InventoryCategoryData $data): InventoryCategory
    {
        return DB::transaction(function () use ($category, $data): InventoryCategory {
            $attributes = [];

            if ($data->nameProvided && $data->name !== null) {
                $newName = trim($data->name);
                if ($newName === '') {
                    throw ValidationException::withMessages([
                        'name' => __('inventory.validation.category_name_invalid'),
                    ]);
                }

                $currentDisplayName = $category->localizedName();
                $nameChanged = mb_strtolower($currentDisplayName) !== mb_strtolower($newName);

                if ($category->translation_key !== null) {
                    if ($nameChanged) {
                        $slug = $this->slugFor($newName);
                        $this->assertUnique($newName, $slug, $category->id);
                        $attributes['name'] = $newName;
                        $attributes['translation_key'] = null;
                        $attributes['slug'] = $slug;
                    }
                } elseif ($nameChanged) {
                    $slug = $this->slugFor($newName);
                    $this->assertUnique($newName, $slug, $category->id);
                    $attributes['name'] = $newName;
                    $attributes['slug'] = $slug;
                }
            }

            if ($data->iconProvided) {
                $attributes['icon'] = $data->icon;
            }
            if ($data->colorProvided) {
                $attributes['color'] = $data->color;
            }
            if ($data->kindProvided) {
                $attributes['kind'] = $data->kind;
            }
            if ($data->sortOrderProvided) {
                $attributes['sort_order'] = $data->sortOrder;
            }
            if ($data->suggestedBlocksProvided) {
                $attributes['suggested_blocks'] = $this->creator->normalizeSuggestedBlocks($data->suggestedBlocks);
            }

            if ($attributes !== []) {
                $category->update($attributes);
            }

            return $category->refresh();
        });
    }

    private function slugFor(string $name): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_invalid'),
            ]);
        }

        return $slug;
    }

    private function assertUnique(string $name, string $slug, ?string $ignoreId): void
    {
        $query = InventoryCategory::query()->whereKeyNot($ignoreId);

        if ((clone $query)->whereNotNull('name')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_name_taken'),
            ]);
        }
        if ((clone $query)->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.category_slug_taken'),
            ]);
        }
    }
}
