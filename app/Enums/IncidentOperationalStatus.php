<?php

namespace App\Enums;

/**
 * Operational status reported for an incident.
 */
enum IncidentOperationalStatus: string
{
    case Working = 'working';
    case Partial = 'partial';
    case OutOfService = 'out_of_service';
}
