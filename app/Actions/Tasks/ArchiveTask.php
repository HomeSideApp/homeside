<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Archives a task and cancels its pending occurrences.
 */
final class ArchiveTask
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Task $task, User $actor): Task
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task): Task {
            $task->update([
                'state' => TaskState::Archived,
                'archived_at' => Carbon::now(),
                'paused_at' => null,
            ]);
            $task->occurrences()
                ->where('status', TaskOccurrenceStatus::Pending->value)
                ->update(['status' => TaskOccurrenceStatus::Cancelled->value]);

            return $task->refresh()->load('occurrences');
        });
    }
}
