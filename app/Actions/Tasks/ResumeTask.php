<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Resumes a paused task occurrence.
 */
final class ResumeTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly StartTask $startTask,
    ) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $actor, $occurrenceId): TaskOccurrence {
            $task->refresh();
            $occurrence = $occurrenceId !== null
                ? TaskOccurrence::query()->where('task_id', $task->id)->whereKey($occurrenceId)->first()
                : TaskOccurrence::query()
                    ->where('task_id', $task->id)
                    ->whereIn('status', [TaskOccurrenceStatus::Paused->value, TaskOccurrenceStatus::Pending->value])
                    ->orderBy('due_date')
                    ->first();
            if ($occurrence === null) {
                return $this->startTask->execute($task, $actor, $occurrenceId);
            }
            if ($occurrence->task_id !== $task->id) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }
            if ($occurrence->status === TaskOccurrenceStatus::Completed) {
                throw ValidationException::withMessages(['occurrence' => 'Completed occurrences cannot be resumed.']);
            }

            $occurrence->update([
                'status' => TaskOccurrenceStatus::InProgress,
                'paused_at' => null,
                'started_at' => $occurrence->started_at ?? Carbon::now(),
            ]);
            $task->update([
                'state' => TaskState::InProgress,
                'paused_at' => null,
            ]);

            return $occurrence->refresh()->load('task');
        });
    }
}
