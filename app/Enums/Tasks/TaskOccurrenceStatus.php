<?php

namespace App\Enums\Tasks;

/**
 * Execution status of a task occurrence.
 */
enum TaskOccurrenceStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';
}
