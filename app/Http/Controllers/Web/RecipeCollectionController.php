<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteRecipeCollectionRequest;
use App\Http\Requests\StoreRecipeCollectionRequest;
use App\Http\Requests\UpdateRecipeCollectionRequest;
use App\Models\Recipe;
use App\Models\RecipeCollection;
use App\Services\Recipes\ManageRecipeCollections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RecipeCollectionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->authenticatedUser($request);

        $collections = RecipeCollection::query()
            ->where('owner_id', $user->id)
            ->with(['recipes' => fn ($query) => $query
                ->select('id', 'name', 'collection_id')
                ->orderBy('name')])
            ->withCount(['recipes', 'children'])
            ->orderBy('path')
            ->get()
            ->map(fn (RecipeCollection $collection): array => [
                ...$this->collectionCard($collection),
                'recipes' => $collection->recipes
                    ->map(fn (Recipe $recipe): array => [
                        'id' => $recipe->id,
                        'name' => $recipe->name,
                        'collection_id' => $recipe->collection_id,
                    ])
                    ->all(),
            ])
            ->all();

        return Inertia::render('recipes/collections/Index', [
            'collections' => $collections,
        ]);
    }

    public function show(Request $request, RecipeCollection $recipeCollection): Response
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeCollection($user->id, $recipeCollection);

        $subcollections = RecipeCollection::query()
            ->where('owner_id', $recipeCollection->owner_id)
            ->where('parent_id', $recipeCollection->id)
            ->withCount(['recipes', 'children'])
            ->orderBy('name')
            ->get()
            ->map(fn (RecipeCollection $collection): array => $this->collectionCard($collection))
            ->all();

        $recipes = $recipeCollection->recipes()
            ->withCount('ingredients')
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'cover_image_path', 'difficulty', 'total_time_seconds'])
            ->map(fn (Recipe $recipe): array => [
                'id' => $recipe->id,
                'name' => $recipe->name,
                'description' => $recipe->description,
                'cover_image_url' => ! empty($recipe->cover_image_path)
                    ? route('images.show', ['type' => 'recipe', 'uuid' => $recipe->id])
                    : null,
                'difficulty' => $recipe->difficulty,
                'total_time_seconds' => $recipe->total_time_seconds,
                'ingredients_count' => (int) $recipe->getAttribute('ingredients_count'),
            ])
            ->all();

        return Inertia::render('recipes/collections/Show', [
            'collection' => [
                'id' => $recipeCollection->id,
                'name' => $recipeCollection->name,
                'path' => $recipeCollection->path,
                'parent_id' => $recipeCollection->parent_id,
                'icon' => $recipeCollection->icon,
                'cover_image_url' => $recipeCollection->cover_image_url,
            ],
            'breadcrumbs' => $this->breadcrumbs($recipeCollection),
            'subcollections' => $subcollections,
            'recipes' => $recipes,
            'collections' => RecipeCollection::query()
                ->where('owner_id', $user->id)
                ->orderBy('path')
                ->get(['id', 'name', 'path', 'parent_id', 'icon', 'cover_image'])
                ->map(fn (RecipeCollection $collection): array => [
                    'id' => $collection->id,
                    'name' => $collection->name,
                    'path' => $collection->path,
                    'parent_id' => $collection->parent_id,
                    'icon' => $collection->icon,
                    'cover_image_url' => $collection->cover_image_url,
                ])
                ->all(),
        ]);
    }

    public function store(StoreRecipeCollectionRequest $request, ManageRecipeCollections $collections): RedirectResponse
    {
        $validated = $request->validated();
        $coverImage = $validated['cover_image'] ?? null;

        $collections->create(
            $this->authenticatedUser($request),
            $validated['name'],
            $validated['parent_id'] ?? null,
            $validated['icon'] ?? null,
            $coverImage instanceof UploadedFile ? $coverImage : null,
        );

        return back()->with('toast', ['type' => 'success', 'message' => __('app.toast.collection_created')]);
    }

    public function update(
        UpdateRecipeCollectionRequest $request,
        RecipeCollection $recipeCollection,
        ManageRecipeCollections $collections,
    ): RedirectResponse {
        $collections->update($recipeCollection, $request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => __('app.toast.collection_renamed')]);
    }

    public function destroy(DeleteRecipeCollectionRequest $request, RecipeCollection $recipeCollection, ManageRecipeCollections $collections): RedirectResponse
    {
        $collections->delete($recipeCollection);

        return to_route('recipes.collections.index')
            ->with('toast', ['type' => 'success', 'message' => __('app.toast.collection_deleted')]);
    }

    public function cover(Request $request, RecipeCollection $recipeCollection): BinaryFileResponse
    {
        $user = $this->authenticatedUser($request);
        $this->authorizeCollection($user->id, $recipeCollection);

        abort_unless(
            is_string($recipeCollection->cover_image)
                && $recipeCollection->cover_image !== ''
                && Storage::disk('local')->exists($recipeCollection->cover_image),
            404,
        );

        return response()->file(
            Storage::disk('local')->path($recipeCollection->cover_image),
            ['Content-Type' => Storage::disk('local')->mimeType($recipeCollection->cover_image)],
        );
    }

    /**
     * @return array{id: string, name: string, path: string|null, parent_id: string|null, icon: string|null, cover_image_url: string|null, recipes_count: int, children_count: int}
     */
    private function collectionCard(RecipeCollection $collection): array
    {
        return [
            'id' => $collection->id,
            'name' => $collection->name,
            'path' => $collection->path,
            'parent_id' => $collection->parent_id,
            'icon' => $collection->icon,
            'cover_image_url' => $collection->cover_image_url,
            'recipes_count' => (int) $collection->getAttribute('recipes_count'),
            'children_count' => (int) $collection->getAttribute('children_count'),
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function breadcrumbs(RecipeCollection $collection): array
    {
        $breadcrumbs = [];
        $seen = [$collection->id => true];
        $parentId = $collection->parent_id;

        while ($parentId !== null && ! isset($seen[$parentId])) {
            $parent = RecipeCollection::query()
                ->where('owner_id', $collection->owner_id)
                ->whereKey($parentId)
                ->first();

            if ($parent === null) {
                break;
            }

            $seen[$parent->id] = true;
            $breadcrumbs[] = ['id' => $parent->id, 'name' => $parent->name];
            $parentId = $parent->parent_id;
        }

        return array_reverse($breadcrumbs);
    }

    private function authorizeCollection(string $userId, RecipeCollection $collection): void
    {
        abort_unless($collection->owner_id === $userId, 403);
    }
}
