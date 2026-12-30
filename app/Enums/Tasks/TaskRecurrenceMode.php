<?php

namespace App\Enums\Tasks;

/**
 * How a recurring task calculates its next occurrence.
 */
enum TaskRecurrenceMode: string
{
    case FixedCalendar = 'fixed_calendar';
    case AfterCompletion = 'after_completion';
}
