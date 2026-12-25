<?php

namespace App\Enums\Inventory;

/**
 * Kind of relationship between two inventory items.
 */
enum InventoryRelationType: string
{
    case PartOf = 'part_of';
    case Accessory = 'accessory';
    case InstalledWith = 'installed_with';
    case Consumable = 'consumable';
    case Spare = 'spare';
}
