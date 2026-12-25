<?php

namespace App\Enums\Inventory;

/**
 * Resolution state of an inventory incident.
 */
enum InventoryIncidentStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
