<?php

namespace App\Enums\Inventory;

/**
 * Recurrence preset for a maintenance task.
 */
enum InventoryMaintenanceFrequency: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Annual = 'annual';
    case OneTime = 'one_time';
    case Custom = 'custom';
}
