<?php

namespace App\Enums\Inventory;

/**
 * Lifecycle state of an inventory item.
 */
enum InventoryItemLifecycleStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
