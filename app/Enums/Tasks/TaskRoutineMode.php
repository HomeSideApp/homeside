<?php

namespace App\Enums\Tasks;

/**
 * Scheduling mode of a routine task.
 */
enum TaskRoutineMode: string
{
    case Scheduled = 'scheduled';
    case OnDemand = 'on_demand';
}
