<?php

namespace App\Enums;

/**
 * Modules that can be enabled for a household.
 */
enum HouseholdModule: string
{
    case ShoppingLists = 'shopping_lists';
    case Recipes = 'recipes';
    case Economy = 'economy';
    case Inventory = 'inventory';
    case Tasks = 'tasks';

    /**
     * Get the human-readable label for the module.
     *
     * @return string A string value.
     */
    public function label(): string
    {
        return match ($this) {
            self::ShoppingLists => 'Shopping lists',
            self::Recipes => 'Recipes',
            self::Economy => 'Economy',
            self::Inventory => 'Inventory',
            self::Tasks => 'Tasks',
        };
    }

    /**
     * Get a short description of what the module provides.
     *
     * @return string A string value.
     */
    public function description(): string
    {
        return match ($this) {
            self::ShoppingLists => 'Manage shared shopping lists',
            self::Recipes => 'Manage recipes and generate lists from them',
            self::Economy => 'Analyse receipts and manage expenses',
            self::Inventory => 'Manage household inventory and storage locations',
            self::Tasks => 'Manage household tasks, routines and maintenance',
        };
    }

    /**
     * Get the icon name for the module.
     *
     * @return string A string value.
     */
    public function icon(): string
    {
        return match ($this) {
            self::ShoppingLists => 'ShoppingCart',
            self::Recipes => 'ChefHat',
            self::Economy => 'Receipt',
            self::Inventory => 'Boxes',
            self::Tasks => 'ListChecks',
        };
    }
}
