<?php

namespace App\Enums\Inventory;

/**
 * Nature of an inventory category.
 */
enum InventoryCategoryKind: string
{
    case Object = 'object';
    case Asset = 'asset';
    case Consumable = 'consumable';
    case Spare = 'spare';
    case Accessory = 'accessory';
}
