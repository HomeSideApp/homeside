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
 * Pauses an in-progress task occurrence.
 */
final class PauseTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly StartTask $startTask,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(Task $task, User $actor, ?string $occurrenceId = null): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $actor, $occurrenceId): TaskOccurrence {
            $task->refresh();
            $occurrence = $occurrenceId !== null
                ? TaskOccurrence::query()->where('task_id', $task->id)->whereKey($occurrenceId)->first()
                : $this->occurrences->ensureInitialOccurrence($task);
            if ($occurrence === null) {
                $occurrence = $this->startTask->execute($task, $actor);
            }
            if ($occurrence->task_id !== $task->id) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }
            if ($occurrence->status === TaskOccurrenceStatus::Completed) {
                throw ValidationException::withMessages(['occurrence' => 'Completed occurrences cannot be paused.']);
            }

            $now = Carbon::now();
            $occurrence->update([
                'status' => TaskOccurrenceStatus::Paused,
                'paused_at' => $now,
                'started_at' => $occurrence->started_at ?? $now,
            ]);
            $task->update([
                'state' => TaskState::Waiting,
                'paused_at' => $now,
            ]);

            return $occurrence->refresh()->load('task');
        });
    }
}
