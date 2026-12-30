<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;

/**
 * Starts a task or maintenance execution occurrence.
 */
final class StartTaskExecution
{
    public function __construct(private readonly StartTask $startTask) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        return $this->startTask->execute($task, $actor, $occurrenceId);
    }
}
