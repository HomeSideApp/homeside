<?php

namespace App\Enums\Inventory;

/**
 * How an inventory item was acquired.
 */
enum InventoryAcquisitionMethod: string
{
    case Purchase = 'purchase';
    case Gift = 'gift';
    case Donation = 'donation';
    case Inheritance = 'inheritance';
    case Other = 'other';
}
