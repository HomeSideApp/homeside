<?php

namespace App\Enums\Tasks;

/**
 * Kind of household task.
 */
enum TaskKind: string
{
    case Task = 'task';
    case Routine = 'routine';
    case Maintenance = 'maintenance';
}
