<?php

namespace App\Actions\Recipes;

use App\Models\Household;
use App\Models\HouseholdRecipe;
use App\Services\Recipes\RecipeProductsBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the recipes shared with a household, with optional search.
 */
final class ListHouseholdRecipes
{
    public function __construct(private readonly RecipeProductsBuilder $products) {}

    /**
     * @param  Household  $household  The household to list recipes for
     * @param  array{search?: string|null, tag?: string|null, difficulty?: string|null, perPage?: int, sort?: string, direction?: string}  $filters
     * @return LengthAwarePaginator<int, HouseholdRecipe>
     */
    public function execute(Household $household, array $filters = []): LengthAwarePaginator
    {
        $query = HouseholdRecipe::where('household_id', $household->id)
            ->with([
                'recipe.tags',
                'recipe.ingredients.product',
                'recipe.references.referencedRecipe.ingredients.product',
                'recipe.owner',
                'sharedBy',
            ]);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('recipe', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('ingredients', function ($ingredients) use ($search) {
                            $ingredients->where('name', 'like', "%{$search}%")
                                ->orWhereHas('product', function ($product) use ($search) {
                                    $product->where('name', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('cookware', function ($cookware) use ($search) {
                            $cookware->where('name', 'like', "%{$search}%");
                        });
                });
            });
        }

        if (! empty($filters['tag'])) {
            $query->whereHas('recipe.tags', fn ($tagQuery) => $tagQuery->where('name', $filters['tag']));
        }

        if (! empty($filters['difficulty'])) {
            $query->whereHas('recipe', fn ($recipeQuery) => $recipeQuery->where('difficulty', $filters['difficulty']));
        }

        $paginator = $query->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id', $filters['direction'] ?? 'desc')
            ->paginate(perPage: $filters['perPage'] ?? 12, columns: ['*'], pageName: 'page');

        $paginator->getCollection()->each(function (HouseholdRecipe $householdRecipe): void {
            if ($householdRecipe->recipe !== null) {
                $householdRecipe->recipe->setAttribute(
                    'products_count',
                    $this->products->count($householdRecipe->recipe),
                );
            }
        });

        return $paginator;
    }
}
