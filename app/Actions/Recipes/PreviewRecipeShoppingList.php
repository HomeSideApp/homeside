<?php

namespace App\Actions\Recipes;

use App\Models\Household;
use App\Models\ListItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\RecipeProductsBuilder;
use App\Services\Recipes\RecipeShoppingListTargets;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Builds the add-to-shopping preview: destination lists and the resolution
 * of every recipe product against the selected list.
 */
final class PreviewRecipeShoppingList
{
    public function __construct(
        private readonly RecipeProductsBuilder $products,
        private readonly RecipeShoppingListTargets $targets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(
        Recipe $recipe,
        User $user,
        ?Household $household = null,
        ?string $listId = null,
        ?int $targetServings = null,
    ): array {
        Gate::forUser($user)->authorize('view', $recipe);

        $servings = (int) ($targetServings ?? $recipe->servings ?? 1);
        if ($servings < 1) {
            $servings = 1;
        }

        $factor = $recipe->servings !== null && $recipe->servings > 0
            ? $servings / $recipe->servings
            : 1.0;

        $targets = $this->targets->for($user, $household);

        $lists = array_map(fn (array $target): array => [
            'id' => $target['list']->id,
            'name' => $target['list']->name,
            'scope' => $target['scope'],
            'scope_label' => $target['scope_label'],
            'household_id' => $target['list']->household_id,
            'household_name' => $target['household_name'],
            'items_count' => (int) $target['list']->getAttribute('items_count'),
        ], $targets);

        $selectedList = null;

        if ($listId !== null) {
            foreach ($targets as $target) {
                if ($target['list']->id === $listId) {
                    $selectedList = $target['list'];

                    break;
                }
            }

            abort_if($selectedList === null, 404);
        }

        $pendingItems = $selectedList !== null
            ? ListItem::query()
                ->where('list_id', $selectedList->id)
                ->where('is_checked', false)
                ->get()
            : new Collection;

        $rows = $this->products->rows($recipe, $factor);
        $items = array_map(
            fn (array $row): array => $this->resolveRow($row, $pendingItems),
            $rows,
        );

        $summary = [
            'in_list' => 0,
            'unit_mismatch' => 0,
            'not_in_list' => 0,
            'new_product' => 0,
            'subrecipe' => 0,
        ];

        foreach ($items as $item) {
            $status = (string) $item['status'];
            if (isset($summary[$status])) {
                $summary[$status]++;
            }

            if ($item['source_recipe_id'] !== null) {
                $summary['subrecipe']++;
            }
        }

        return [
            'recipe' => [
                'id' => $recipe->id,
                'name' => $recipe->name,
                'servings' => $recipe->servings,
                'target_servings' => $servings,
                'products_count' => count($rows),
            ],
            'target_servings' => $servings,
            'lists' => $lists,
            'selected_list_id' => $selectedList?->id,
            'items' => $items,
            'summary' => $summary,
        ];
    }

    /**
     * Resolve one product row against the selected list's pending items.
     *
     * @param  array<string, mixed>  $row
     * @param  Collection<int, ListItem>  $pendingItems
     * @return array<string, mixed>
     */
    private function resolveRow(array $row, Collection $pendingItems): array
    {
        $productId = is_string($row['product_id'] ?? null) ? $row['product_id'] : null;
        $recipeQuantity = is_numeric($row['quantity'] ?? null) ? (float) $row['quantity'] : null;
        $recipeUnit = is_string($row['unit'] ?? null) ? $row['unit'] : null;

        $existing = null;
        if ($productId !== null) {
            $existing = $pendingItems->first(
                fn (ListItem $item): bool => is_string($item->product_id) && $item->product_id === $productId,
            );
        }

        $status = 'not_in_list';
        $existingQuantity = null;
        $existingUnit = null;
        $existingItemId = null;

        if ($productId === null) {
            $status = 'new_product';
        } elseif ($existing !== null) {
            $sameUnit = $this->normalizeUnit($existing->unit) === $this->normalizeUnit($recipeUnit);
            $status = $sameUnit ? 'in_list' : 'unit_mismatch';
            $existingQuantity = (float) $existing->quantity;
            $existingUnit = $existing->unit;
            $existingItemId = $existing->id;
        }

        $defaultFinalQuantity = $recipeQuantity;
        $defaultFinalUnit = $recipeUnit;

        if ($status === 'in_list') {
            $defaultFinalQuantity = $existingQuantity + ($recipeQuantity ?? 0.0);
            $defaultFinalUnit = $existingUnit ?? $recipeUnit;
        } elseif ($status === 'unit_mismatch') {
            $defaultFinalQuantity = $existingQuantity;
            $defaultFinalUnit = $existingUnit ?? $recipeUnit;
        }

        return [
            'key' => $row['key'] ?? null,
            'ingredient_id' => $row['ingredient_id'] ?? null,
            'product_id' => $productId,
            'product_name' => $row['product_name'] ?? null,
            'custom_name' => $row['custom_name'] ?? null,
            'name' => $row['name'] ?? '',
            'recipe_quantity' => $recipeQuantity,
            'recipe_unit' => $recipeUnit,
            'recipe_quantity_text' => $row['quantity_text'] ?? null,
            'status' => $status,
            'existing_item_id' => $existingItemId,
            'existing_quantity' => $existingQuantity,
            'existing_unit' => $existingUnit,
            'default_final_quantity' => $defaultFinalQuantity,
            'default_final_unit' => $defaultFinalUnit,
            'source_recipe_id' => $row['source_recipe_id'] ?? null,
            'source_recipe_name' => $row['source_recipe_name'] ?? null,
            'source_scale' => $row['source_scale'] ?? null,
            'optional' => (bool) ($row['optional'] ?? false),
        ];
    }

    private function normalizeUnit(?string $unit): string
    {
        return mb_strtolower(trim((string) ($unit ?? '')));
    }
}
