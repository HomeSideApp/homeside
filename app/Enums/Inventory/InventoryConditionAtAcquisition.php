<?php

namespace App\Enums\Inventory;

/**
 * Condition of an inventory item when it was acquired.
 */
enum InventoryConditionAtAcquisition: string
{
    case New = 'new';
    case Used = 'used';
    case Refurbished = 'refurbished';
}
