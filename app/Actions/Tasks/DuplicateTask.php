<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskCloner;
use App\Services\Tasks\TasksGuard;

/**
 * Duplicates a task configuration into a fresh pending task.
 */
final class DuplicateTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskCloner $cloner,
    ) {}

    public function execute(Task $task, User $actor): Task
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return $this->cloner->clone($task, $actor);
    }
}
