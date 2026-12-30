<?php

namespace App\Enums;

/**
 * Severity level of a household incident.
 */
enum IncidentSeverity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';
}
