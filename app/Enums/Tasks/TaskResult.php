<?php

namespace App\Enums\Tasks;

/**
 * Result recorded when an occurrence is finished.
 */
enum TaskResult: string
{
    case Correct = 'correct';
    case WithIncidents = 'with_incidents';
    case Incorrect = 'incorrect';
}
