<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrenceStep;
use App\Models\User;

/**
 * Marks one checklist step completed for a routine occurrence.
 */
final class CompleteRoutineStep
{
    public function __construct(private readonly SetTaskExecutionStep $steps) {}

    public function execute(Task $task, string $stepId, User $actor, ?string $occurrenceId = null): TaskOccurrenceStep
    {
        return $this->steps->execute($task, $stepId, $actor, true, $occurrenceId);
    }
}
