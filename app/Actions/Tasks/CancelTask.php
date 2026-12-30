<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a task and its pending occurrences.
 */
final class CancelTask
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Task $task, User $actor): Task
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task): Task {
            $task->update([
                'state' => TaskState::Cancelled,
                'paused_at' => null,
            ]);
            $task->occurrences()
                ->where('status', TaskOccurrenceStatus::Pending->value)
                ->update(['status' => TaskOccurrenceStatus::Cancelled->value]);

            return $task->refresh()->load('occurrences');
        });
    }
}
