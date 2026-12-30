<?php

namespace App\Enums\Tasks;

/**
 * Scope affected by an occurrence reschedule.
 */
enum TaskRescheduleScope: string
{
    case Single = 'single';
    case Future = 'future';
}
