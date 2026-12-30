<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskExecutionProgressData;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskExecutionResolver;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;

/**
 * Persists measurements and notes for an execution before finalization.
 */
final class UpdateTaskExecution
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskExecutionResolver $executions,
    ) {}

    public function execute(Task $task, TaskExecutionProgressData $data, User $actor): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $data): TaskOccurrence {
            $task->refresh();
            $occurrence = $this->executions->resolve($task, $data->occurrenceId);
            $this->executions->assertMutable($occurrence);

            $attributes = [];
            if ($data->hasMeasurements) {
                $attributes['measurements'] = $data->measurements ?? [];
            }
            if ($data->hasNotes) {
                $attributes['notes'] = $data->notes;
            }
            if ($attributes !== []) {
                $occurrence->update($attributes);
            }

            return $occurrence->refresh()->load([
                'task',
                'assignedMember.user',
                'completedByMember.user',
                'occurrenceSteps',
                'materials',
                'photos',
            ]);
        });
    }
}
