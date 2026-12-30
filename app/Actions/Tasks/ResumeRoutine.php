<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Validation\ValidationException;

final class ResumeRoutine
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly ResumeTask $resumeTask,
    ) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);
        if ($task->kind !== TaskKind::Routine) {
            throw ValidationException::withMessages(['task' => 'The task is not a routine.']);
        }

        return $this->resumeTask->execute($task, $actor, $occurrenceId);
    }
}
