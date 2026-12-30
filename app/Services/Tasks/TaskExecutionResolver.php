<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the active or requested occurrence for an execution mutation.
 */
final class TaskExecutionResolver
{
    public function __construct(private readonly TaskOccurrenceManager $occurrences) {}

    public function resolve(Task $task, ?string $occurrenceId = null, ?CarbonInterface $fallbackDate = null): TaskOccurrence
    {
        if ($occurrenceId !== null) {
            $occurrence = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereKey($occurrenceId)
                ->first();
            if ($occurrence === null) {
                throw ValidationException::withMessages([
                    'occurrence' => __('tasks.validation.occurrence_not_in_task'),
                ]);
            }

            return $occurrence;
        }

        $occurrence = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->first();
        if ($occurrence !== null) {
            return $occurrence;
        }

        return $this->occurrences->ensureOccurrenceForDate(
            $task,
            $fallbackDate ?? $task->due_date ?? Carbon::today(),
            $task->due_time,
        );
    }

    public function assertMutable(TaskOccurrence $occurrence): void
    {
        if (in_array($occurrence->status, [
            TaskOccurrenceStatus::Completed,
            TaskOccurrenceStatus::Cancelled,
            TaskOccurrenceStatus::Skipped,
        ], true)) {
            throw ValidationException::withMessages([
                'occurrence' => __('tasks.validation.execution_completed'),
            ]);
        }
    }
}
