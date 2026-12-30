<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Starts an execution of a routine, creating its occurrence for on-demand routines.
 */
final class StartRoutine
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly StartTask $startTask,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(Task $task, User $actor): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);
        if ($task->kind !== TaskKind::Routine) {
            throw ValidationException::withMessages(['task' => 'The task is not a routine.']);
        }

        $task->refresh();
        $existing = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->orderBy('due_date')
            ->first();
        if ($existing === null) {
            $existing = $this->occurrences->ensureOccurrenceForDate(
                $task,
                $task->due_date ?? Carbon::today(),
                $task->due_time,
            );
        }

        $occurrence = $existing->status === TaskOccurrenceStatus::InProgress
            ? $existing
            : $this->startTask->execute($task, $actor, $existing->id);

        foreach ($task->checklistSteps()->pluck('id') as $stepId) {
            $occurrence->occurrenceSteps()->firstOrCreate(['checklist_step_id' => $stepId]);
        }

        return $occurrence->refresh()->load(['occurrenceSteps', 'task']);
    }
}
