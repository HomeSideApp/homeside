<?php

namespace App\Enums\Inventory;

/**
 * Severity of an incident recorded on an inventory item.
 */
enum InventoryIncidentImpact: string
{
    case OutOfService = 'out_of_service';
    case Limited = 'limited';
    case Preventive = 'preventive';
}
