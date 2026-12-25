<?php

namespace App\Enums\Inventory;

/**
 * Fixed measurement units available for inventory quantities.
 */
enum InventoryUnit: string
{
    case Unit = 'unit';
    case Box = 'box';
    case Liter = 'liter';
    case Kilogram = 'kilogram';
    case Gram = 'gram';
    case Pack = 'pack';
    case Set = 'set';
    case Meter = 'meter';
}
