<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finishes a routine, requiring every required step to be completed first.
 */
final class FinishRoutine
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly CompleteTask $completeTask,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(
        Task $task,
        User $actor,
        ?string $occurrenceId = null,
        ?CarbonInterface $completedAt = null,
    ): TaskOccurrence {
        $this->guard->assertWrite($actor, $task->household_id);
        if ($task->kind !== TaskKind::Routine) {
            throw ValidationException::withMessages(['task' => 'The task is not a routine.']);
        }

        return DB::transaction(function () use ($task, $actor, $occurrenceId, $completedAt): TaskOccurrence {
            $task->refresh();
            $occurrence = $occurrenceId !== null
                ? TaskOccurrence::query()->where('task_id', $task->id)->whereKey($occurrenceId)->first()
                : TaskOccurrence::query()
                    ->where('task_id', $task->id)
                    ->whereIn('status', [
                        TaskOccurrenceStatus::Pending->value,
                        TaskOccurrenceStatus::InProgress->value,
                        TaskOccurrenceStatus::Paused->value,
                    ])
                    ->orderBy('due_date')
                    ->first();
            if ($occurrence === null) {
                $occurrence = $this->occurrences->ensureOccurrenceForDate(
                    $task,
                    $task->due_date ?? Carbon::today(),
                    $task->due_time,
                );
            }
            if ($occurrence->task_id !== $task->id) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }

            $requiredIds = $task->checklistSteps()->where('is_required', true)->pluck('id');
            foreach ($requiredIds as $requiredId) {
                $row = $occurrence->occurrenceSteps()->where('checklist_step_id', $requiredId)->first();
                if ($row?->completed_at === null) {
                    throw ValidationException::withMessages([
                        'steps' => 'All required steps must be completed before finishing the routine.',
                    ]);
                }
            }

            return $this->completeTask->execute($task, $actor, $occurrence->id, $completedAt);
        });
    }
}
