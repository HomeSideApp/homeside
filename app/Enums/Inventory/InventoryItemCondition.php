<?php

namespace App\Enums\Inventory;

/**
 * Physical condition of an inventory item or individualized unit.
 */
enum InventoryItemCondition: string
{
    case New = 'new';
    case Good = 'good';
    case Fair = 'fair';
    case NeedsRepair = 'needs_repair';
    case OutOfService = 'out_of_service';
}
