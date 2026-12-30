<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskRescheduleData;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskRescheduleScope;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reschedules a single occurrence or all future occurrences of a task.
 */
final class RescheduleTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(Task $task, TaskRescheduleData $data, User $actor): TaskOccurrence
    {
        $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $data): TaskOccurrence {
            $task->refresh();
            $occurrence = $data->occurrenceId !== null
                ? TaskOccurrence::query()->where('task_id', $task->id)->whereKey($data->occurrenceId)->first()
                : null;
            if ($data->occurrenceId !== null && $occurrence === null) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }
            if ($occurrence === null) {
                $occurrence = $this->occurrences->ensureInitialOccurrence($task)
                    ?? $this->occurrences->ensureOccurrenceForDate($task, $task->due_date ?? Carbon::today(), $task->due_time);
            }

            $newDate = $data->dueDate->copy()->startOfDay();
            $newTime = $data->dueTime ?? $occurrence->due_time;

            if ($data->scope === TaskRescheduleScope::Single) {
                $originalDate = $occurrence->original_due_date ?? $occurrence->due_date;
                $originalTime = $occurrence->original_due_time ?? $occurrence->due_time;
                $occurrence->update([
                    'due_date' => $newDate->toDateString(),
                    'due_time' => $newTime,
                    'original_due_date' => $originalDate->toDateString(),
                    'original_due_time' => $originalTime,
                    'reschedule_scope' => TaskRescheduleScope::Single,
                ]);

                if ($task->recurrence_frequency === null) {
                    $task->update([
                        'due_date' => $newDate->toDateString(),
                        'due_time' => $newTime,
                    ]);
                }

                return $occurrence->refresh()->load('task');
            }

            $oldDate = $occurrence->due_date->copy()->startOfDay();
            $deltaDays = (int) round($oldDate->diffInDays($newDate, false));
            $threshold = $oldDate->toDateString();

            $future = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereIn('status', [
                    TaskOccurrenceStatus::Pending->value,
                    TaskOccurrenceStatus::InProgress->value,
                    TaskOccurrenceStatus::Paused->value,
                ])
                ->whereDate('due_date', '>=', $threshold)
                ->orderBy('due_date')
                ->get();

            foreach ($future as $item) {
                $shifted = $item->due_date->copy()->addDays($deltaDays);
                $update = [
                    'due_date' => $shifted->toDateString(),
                    'original_due_date' => ($item->original_due_date ?? $item->due_date)->toDateString(),
                    'original_due_time' => $item->original_due_time ?? $item->due_time,
                    'reschedule_scope' => TaskRescheduleScope::Future,
                ];
                if ($item->id === $occurrence->id && $newTime !== null) {
                    $update['due_time'] = $newTime;
                } elseif ($data->dueTime !== null) {
                    $update['due_time'] = $newTime;
                }
                $item->update($update);
            }

            $taskUpdates = [];
            $seriesStart = ($occurrence->original_due_date ?? $oldDate)->toDateString();
            if ($task->due_date !== null && $task->due_date->toDateString() >= $seriesStart) {
                $taskUpdates['due_date'] = $newDate->toDateString();
                if ($newTime !== null) {
                    $taskUpdates['due_time'] = $newTime;
                }
            }
            if ($task->recurrence_starts_at !== null) {
                $taskUpdates['recurrence_starts_at'] = $task->recurrence_starts_at->copy()->addDays($deltaDays)->toDateString();
            }
            if ($task->recurrence_next_at !== null) {
                $taskUpdates['recurrence_next_at'] = $task->recurrence_next_at->copy()->addDays($deltaDays);
            }
            if ($taskUpdates !== []) {
                $task->update($taskUpdates);
            }

            return $occurrence->refresh()->load('task');
        });
    }
}
