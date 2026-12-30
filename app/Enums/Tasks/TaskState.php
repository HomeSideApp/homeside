<?php

namespace App\Enums\Tasks;

/**
 * Lifecycle state of a household task.
 */
enum TaskState: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Archived = 'archived';
}
