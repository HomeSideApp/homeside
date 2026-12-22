<?php

namespace App\Actions\Households;

use App\Enums\TransactionType;
use App\Models\EconomicTransaction;
use App\Models\ListItem;
use Illuminate\Support\Facades\DB;

/**
 * Computes the per-household summary stats shown on the households index screen.
 *
 * Every figure is aggregated for the whole set of households in one grouped query
 * per source, so rendering the list never issues one query per household.
 */
final class GetHouseholdIndexStats
{
    /**
     * @param  array<int, string>  $householdIds  The households to summarize.
     * @return array<string, array{shopping_items: int, recipes: int, expenses_total: float}>
     */
    public function execute(array $householdIds): array
    {
        if ($householdIds === []) {
            return [];
        }

        $shoppingItems = ListItem::query()
            ->join('shopping_lists', 'shopping_lists.id', '=', 'list_items.list_id')
            ->whereIn('shopping_lists.household_id', $householdIds)
            ->where('list_items.is_checked', false)
            ->whereNull('shopping_lists.deleted_at')
            ->groupBy('shopping_lists.household_id')
            ->selectRaw('shopping_lists.household_id as household_id, count(*) as aggregate')
            ->pluck('aggregate', 'household_id');

        $recipes = DB::table('household_recipes')
            ->join('recipes', 'recipes.id', '=', 'household_recipes.recipe_id')
            ->whereIn('household_recipes.household_id', $householdIds)
            ->groupBy('household_recipes.household_id')
            ->selectRaw('household_recipes.household_id as household_id, count(*) as aggregate')
            ->pluck('aggregate', 'household_id');

        $expenses = EconomicTransaction::query()
            ->whereIn('household_id', $householdIds)
            ->where('type', TransactionType::Expense->value)
            ->groupBy('household_id')
            ->selectRaw('household_id, SUM(amount_minor) as total_minor')
            ->pluck('total_minor', 'household_id');

        $stats = [];

        foreach ($householdIds as $householdId) {
            $stats[$householdId] = [
                'shopping_items' => (int) ($shoppingItems[$householdId] ?? 0),
                'recipes' => (int) ($recipes[$householdId] ?? 0),
                'expenses_total' => round(((int) ($expenses[$householdId] ?? 0)) / 100, 2),
            ];
        }

        return $stats;
    }
}
