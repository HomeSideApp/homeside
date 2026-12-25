<?php

namespace App\Enums\Inventory;

/**
 * Unit used by a custom maintenance interval.
 */
enum InventoryIntervalUnit: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
}
