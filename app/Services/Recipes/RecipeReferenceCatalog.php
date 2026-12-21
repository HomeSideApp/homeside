<?php

namespace App\Services\Recipes;

use App\Models\Household;
use App\Models\Recipe;
use App\Models\User;
use App\Support\HouseholdAccess;

/**
 * Builds the plain-text catalog of recipes the user owns that could be linked
 * as a component of a recipe being generated.
 *
 * This is handed to the model as prompt context instead of exposed as a tool:
 * combining tool-calling with a json_schema response_format makes some
 * OpenAI-compatible endpoints echo the tool definition into the structured
 * payload instead of invoking it, which corrupts the generated recipe.
 *
 * Scoping is by ownership, matching both the manual editor's reference picker
 * and RecipeReferenceSynchronizer's path resolution: a reference to a recipe
 * the user does not own would not resolve when the recipe is persisted.
 */
final class RecipeReferenceCatalog
{
    /**
     * Maximum number of recipes listed, to bound the prompt size.
     */
    private const MAX_RECIPES = 200;

    /**
     * Build the catalog block for the given user, or null when they own no
     * recipes (the caller then adds nothing to the prompt).
     *
     * Every line carries the id and the exact Cooklang path so the model can
     * link a recipe without guessing how it is named or where it lives.
     */
    public function build(User $user): ?string
    {
        $recipes = Recipe::query()
            ->where('owner_id', $user->id)
            ->with('collection')
            ->orderBy('name')
            ->limit(self::MAX_RECIPES)
            ->get(['id', 'name', 'servings', 'collection_id']);

        if ($recipes->isEmpty()) {
            return null;
        }

        $lines = $recipes->map(fn (Recipe $recipe): string => sprintf(
            '- "%s"%s | id: %s | ruta: ./%s',
            $recipe->name,
            $recipe->servings !== null ? " ({$recipe->servings} raciones)" : '',
            $recipe->id,
            $this->pathFor($recipe),
        ));

        return 'Recetas que ya tiene el usuario y que puedes enlazar como componente '
            ."(no las expliques: referencia su ruta en el paso y declara el enlace en \"recipe_references\"):\n"
            .$lines->implode("\n");
    }

    /**
     * Build the editor subrecipe catalog: the user's own recipes and the
     * active household's shared recipes, with the path, servings and parsed
     * yield values the subrecipe modal needs.
     *
     * @return array<int, array{
     *     id: string,
     *     name: string,
     *     path: string,
     *     label: string,
     *     collection_path: string|null,
     *     servings: int|null,
     *     yield_text: string|null,
     *     yields: list<array{amount: float, unit: string}>,
     *     is_shared: bool
     * }>
     */
    public function editorCatalog(User $user, ?Household $household = null, ?string $excludeRecipeId = null): array
    {
        $owned = Recipe::query()
            ->where('owner_id', $user->id)
            ->when($excludeRecipeId !== null, fn ($query) => $query->whereKeyNot($excludeRecipeId))
            ->with('collection')
            ->orderBy('name')
            ->limit(self::MAX_RECIPES)
            ->get(['id', 'name', 'servings', 'yield_text', 'collection_id']);

        $shared = collect();

        if ($household !== null && app(HouseholdAccess::class)->allows($user, $household, 'recipes')) {
            $shared = Recipe::query()
                ->where('owner_id', '!=', $user->id)
                ->whereHas('households', fn ($query) => $query->where('households.id', $household->id))
                ->when($excludeRecipeId !== null, fn ($query) => $query->whereKeyNot($excludeRecipeId))
                ->with('collection')
                ->orderBy('name')
                ->limit(self::MAX_RECIPES)
                ->get(['id', 'name', 'servings', 'yield_text', 'collection_id']);
        }

        $recipes = $owned->concat($shared)
            ->unique('id')
            ->sortBy('name')
            ->values();

        $sharedIds = $shared->pluck('id')->flip();

        return $recipes->map(function (Recipe $recipe) use ($sharedIds): array {
            $path = './'.$this->pathFor($recipe);
            $collectionPath = $recipe->collection?->path;

            return [
                'id' => $recipe->id,
                'name' => $recipe->name,
                'path' => $path,
                'label' => $this->pathFor($recipe),
                'collection_path' => $collectionPath,
                'servings' => $recipe->servings,
                'yield_text' => $recipe->yield_text,
                'yields' => $this->parseYields($recipe->yield_text),
                'is_shared' => $sharedIds->has($recipe->id),
            ];
        })->values()->all();
    }

    /**
     * Parse a free-text yield into numeric amount and unit options.
     *
     * @return list<array{amount: float, unit: string}>
     */
    public function parseYields(?string $yieldText): array
    {
        if ($yieldText === null || trim($yieldText) === '') {
            return [];
        }

        $yields = [];

        foreach (preg_split('/[,;]+/', $yieldText) ?: [] as $part) {
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*([\p{L}]+)/u', trim($part), $matches) !== 1) {
                continue;
            }

            $yields[] = [
                'amount' => (float) str_replace(',', '.', $matches[1]),
                'unit' => $matches[2],
            ];
        }

        return $yields;
    }

    /**
     * Compute the reference path of a recipe, excluding the './' prefix.
     *
     * Mirrors RecipeReferenceSynchronizer's canonical form (collection path
     * plus name) so the path written by the model resolves back to the same
     * recipe when the reference is persisted.
     */
    public function pathFor(Recipe $recipe): string
    {
        return collect([$recipe->collection?->path, $recipe->name])
            ->filter()
            ->implode('/');
    }
}
