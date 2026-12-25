<?php

namespace App\Enums\Inventory;

/**
 * Ownership scope of an inventory item.
 */
enum InventoryOwnerType: string
{
    case Household = 'household';
    case Member = 'member';
}
