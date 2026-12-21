<?php

namespace App\Services\Recipes;

use App\Models\Household;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;

/**
 * Resolves the shopping lists a recipe can be added to in a given scope.
 */
final class RecipeShoppingListTargets
{
    /**
     * @return list<array{list: ShoppingList, scope: string, scope_label: string, household_name: string|null}>
     */
    public function for(User $user, ?Household $household = null): array
    {
        $access = app(HouseholdAccess::class);
        $targets = [];

        $householdModel = $household;
        if ($householdModel === null && $user->active_household_id !== null) {
            $householdModel = Household::query()->find($user->active_household_id);
        }

        if (
            $householdModel !== null
            && $access->allows($user, $householdModel, 'shopping_lists', true)
            && $access->allows($user, $householdModel, 'recipes', true)
        ) {
            $lists = ShoppingList::query()
                ->where('household_id', $householdModel->id)
                ->withCount('items')
                ->orderBy('name')
                ->get();

            foreach ($lists as $list) {
                $targets[] = [
                    'list' => $list,
                    'scope' => 'household',
                    'scope_label' => 'Hogar: '.$householdModel->name,
                    'household_name' => $householdModel->name,
                ];
            }
        }

        $personalLists = ShoppingList::query()
            ->whereNull('household_id')
            ->where('created_by', $user->id)
            ->withCount('items')
            ->orderBy('name')
            ->get();

        foreach ($personalLists as $list) {
            $targets[] = [
                'list' => $list,
                'scope' => 'personal',
                'scope_label' => 'Personal',
                'household_name' => null,
            ];
        }

        return $targets;
    }
}
