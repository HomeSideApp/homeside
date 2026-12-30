<?php

namespace App\Enums\Tasks;

/**
 * Priority of a household task.
 */
enum TaskPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
