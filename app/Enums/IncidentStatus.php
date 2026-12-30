<?php

namespace App\Enums;

/**
 * Resolution state of a household incident.
 */
enum IncidentStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
