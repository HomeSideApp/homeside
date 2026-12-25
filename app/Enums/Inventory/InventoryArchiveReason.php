<?php

namespace App\Enums\Inventory;

/**
 * Reason why an inventory item was archived.
 */
enum InventoryArchiveReason: string
{
    case SubstitutedByNew = 'substituted_by_new';
    case EndOfLife = 'end_of_life';
    case SoldOrDonated = 'sold_or_donated';
    case Recycled = 'recycled';
    case Other = 'other';
}
