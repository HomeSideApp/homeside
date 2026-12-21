<?php

namespace App\Actions\Recipes;

use App\Actions\Products\CreatePersonalProduct;
use App\Actions\ShoppingLists\AddListItem;
use App\Data\Products\CreatePersonalProductData;
use App\Models\Household;
use App\Models\ListItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\Recipes\RecipeShoppingListTargets;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Writes the rows selected in the add-to-shopping modal into the destination
 * shopping list.
 */
final class ConfirmRecipeShoppingList
{
    public function __construct(
        private readonly RecipeShoppingListTargets $targets,
        private readonly CreatePersonalProduct $createPersonalProduct,
        private readonly AddListItem $addListItem,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{list_id: string, created: int, updated: int, skipped: int}
     */
    public function execute(Recipe $recipe, User $user, ?Household $household, array $data): array
    {
        Gate::forUser($user)->authorize('view', $recipe);

        $listId = is_string($data['list_id'] ?? null) ? $data['list_id'] : '';
        $list = $this->resolveTargetList($recipe, $user, $household, $listId);
        Gate::forUser($user)->authorize('update', $list);

        $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $servings = isset($data['target_servings']) && is_numeric($data['target_servings'])
            ? (int) $data['target_servings']
            : ($recipe->servings !== null ? (int) $recipe->servings : null);

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $recipe, $user, $list, $servings, &$created, &$updated, &$skipped): void {
            foreach ($rows as $row) {
                if (! is_array($row) || ! $this->rowIsIncluded($row)) {
                    $skipped++;

                    continue;
                }

                $productId = is_string($row['product_id'] ?? null) && $row['product_id'] !== ''
                    ? $row['product_id']
                    : null;
                $customName = $this->stringOrNull($row['custom_name'] ?? null);
                $name = $this->stringOrNull($row['name'] ?? null) ?? $customName;

                if ($productId === null) {
                    if ($name === null) {
                        $skipped++;

                        continue;
                    }

                    $productId = $this->findOrCreatePersonalProduct($user, $name)->id;
                    $customName = null;
                }

                $quantity = $this->numberOrNull($row['final_quantity'] ?? $row['recipe_quantity'] ?? null);
                $unit = $this->stringOrNull($row['unit'] ?? $row['recipe_unit'] ?? null);
                $notes = $this->stringOrNull($row['notes'] ?? null);
                $sourceRecipeId = $this->stringOrNull($row['source_recipe_id'] ?? null) ?? $recipe->id;

                $existing = ListItem::query()
                    ->where('list_id', $list->id)
                    ->where('is_checked', false)
                    ->whereNotNull('product_id')
                    ->where('product_id', $productId)
                    ->orderBy('seq')
                    ->first();

                if ($existing !== null) {
                    $changes = array_filter([
                        'quantity' => $quantity,
                        'unit' => $unit,
                        'notes' => $notes,
                    ], fn (mixed $value): bool => $value !== null);

                    if ($changes !== []) {
                        $existing->update($changes);
                    }

                    $updated++;

                    continue;
                }

                $originalQuantity = $this->numberOrNull($row['original_quantity'] ?? $row['recipe_quantity'] ?? $quantity);
                $originalUnit = $this->stringOrNull($row['original_unit'] ?? $row['recipe_unit'] ?? $unit);

                $this->addListItem->execute($list, [
                    'product_id' => $productId,
                    'custom_name' => $customName,
                    'quantity' => $quantity ?? 1,
                    'unit' => $unit,
                    'notes' => $notes,
                    'source_type' => 'recipe',
                    'source_id' => $sourceRecipeId,
                    'original_quantity' => $originalQuantity,
                    'original_unit' => $originalUnit,
                    'scaled_servings' => $servings !== null ? max(1, $servings) : null,
                ], $user->id);

                $created++;
            }
        });

        return [
            'list_id' => $list->id,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    private function resolveTargetList(Recipe $recipe, User $user, ?Household $household, string $listId): ShoppingList
    {
        foreach ($this->targets->for($user, $household) as $target) {
            if ($target['list']->id === $listId) {
                return $target['list'];
            }
        }

        abort(404);
    }

    private function findOrCreatePersonalProduct(User $user, string $name): Product
    {
        $existing = Product::query()
            ->where('is_personal', true)
            ->where('created_by', $user->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing instanceof Product) {
            return $existing;
        }

        return $this->createPersonalProduct->execute(
            new CreatePersonalProductData($name, null, null),
            $user->id,
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function rowIsIncluded(array $row): bool
    {
        if (! array_key_exists('include', $row)) {
            return true;
        }

        $value = $row['include'];
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value) || is_int($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
        }

        return false;
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function numberOrNull(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
