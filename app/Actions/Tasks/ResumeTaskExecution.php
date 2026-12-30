<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;

/**
 * Resumes a paused task or maintenance execution occurrence.
 */
final class ResumeTaskExecution
{
    public function __construct(private readonly ResumeTask $resumeTask) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        return $this->resumeTask->execute($task, $actor, $occurrenceId);
    }
}
