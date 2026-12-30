<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;

/**
 * Pauses an in-progress task or maintenance execution occurrence.
 */
final class PauseTaskExecution
{
    public function __construct(private readonly PauseTask $pauseTask) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        return $this->pauseTask->execute($task, $actor, $occurrenceId);
    }
}
