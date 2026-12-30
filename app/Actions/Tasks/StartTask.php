<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Starts (or resumes) execution of a task/maintenance occurrence.
 */
final class StartTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $occurrenceId): TaskOccurrence {
            $task->refresh();
            if (in_array($task->state, [TaskState::Archived, TaskState::Cancelled], true)) {
                throw ValidationException::withMessages(['task' => 'Archived or cancelled tasks cannot be started.']);
            }

            $occurrence = $this->resolveOccurrence($task, $occurrenceId);
            if ($occurrence->status === TaskOccurrenceStatus::Completed) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence is already completed.']);
            }

            $now = Carbon::now();
            $occurrence->update([
                'status' => TaskOccurrenceStatus::InProgress,
                'started_at' => $occurrence->started_at ?? $now,
                'paused_at' => null,
            ]);
            $task->update([
                'state' => TaskState::InProgress,
                'paused_at' => null,
            ]);

            return $occurrence->refresh()->load('task');
        });
    }

    private function resolveOccurrence(Task $task, ?string $occurrenceId): TaskOccurrence
    {
        if ($occurrenceId !== null) {
            $occurrence = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereKey($occurrenceId)
                ->first();
            if ($occurrence === null) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }

            return $occurrence;
        }

        $occurrence = $this->occurrences->ensureInitialOccurrence($task);
        if ($occurrence !== null) {
            return $occurrence;
        }

        return $this->occurrences->ensureOccurrenceForDate(
            $task,
            $task->due_date ?? Carbon::today(),
            $task->due_time,
        );
    }
}
