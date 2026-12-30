<?php

namespace App\Enums\Tasks;

/**
 * Checklist execution mode for a household task.
 */
enum TaskExecutionMode: string
{
    case Sequential = 'sequential';
    case Independent = 'independent';
}
