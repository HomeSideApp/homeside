<?php

namespace App\Enums\Inventory;

/**
 * Kind of document attached to an inventory item.
 */
enum InventoryDocumentKind: string
{
    case Invoice = 'invoice';
    case Manual = 'manual';
    case Certificate = 'certificate';
    case Warranty = 'warranty';
    case Photo = 'photo';
    case Other = 'other';
}
