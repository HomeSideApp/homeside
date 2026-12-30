<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Creates and advances occurrence rows for tasks, routines and maintenance.
 */
final class TaskOccurrenceManager
{
    public function __construct(private readonly TaskRecurrenceCalculator $calculator) {}

    public function ensureInitialOccurrence(Task $task): ?TaskOccurrence
    {
        $existing = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $dueDate = $task->due_date ?? $task->recurrence_starts_at;
        if ($dueDate === null && $task->recurrence_frequency !== null) {
            $dueDate = Carbon::today();
        }
        $isScheduledRoutine = $task->kind === TaskKind::Routine
            && ($task->routine_mode === null || $task->routine_mode === TaskRoutineMode::Scheduled);
        if ($dueDate === null && ! $isScheduledRoutine) {
            return null;
        }
        $dueDate ??= Carbon::today();

        $occurrence = TaskOccurrence::query()->create([
            'household_id' => $task->household_id,
            'task_id' => $task->id,
            'due_date' => $dueDate->toDateString(),
            'due_time' => $task->due_time,
            'original_due_date' => $dueDate->toDateString(),
            'original_due_time' => $task->due_time,
            'status' => TaskOccurrenceStatus::Pending,
            'assigned_member_id' => $task->assigned_member_id,
        ]);
        $this->syncOccurrenceSteps($task, $occurrence);
        $this->syncNextAt($task, $occurrence);

        return $occurrence;
    }

    public function ensureOccurrenceForDate(Task $task, CarbonInterface $dueDate, ?string $dueTime = null): TaskOccurrence
    {
        $existing = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereDate('due_date', $dueDate->toDateString())
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $occurrence = TaskOccurrence::query()->create([
            'household_id' => $task->household_id,
            'task_id' => $task->id,
            'due_date' => $dueDate->toDateString(),
            'due_time' => $dueTime ?? $task->due_time,
            'original_due_date' => $dueDate->toDateString(),
            'original_due_time' => $dueTime ?? $task->due_time,
            'status' => TaskOccurrenceStatus::Pending,
            'assigned_member_id' => $task->assigned_member_id,
        ]);
        $this->syncOccurrenceSteps($task, $occurrence);

        return $occurrence;
    }

    public function materializeForRange(Household $household, Carbon $start, Carbon $end, ?Task $task = null): int
    {
        $query = Task::query()
            ->where('household_id', $household->id)
            ->whereNotNull('recurrence_frequency')
            ->whereNotIn('state', [TaskState::Archived->value, TaskState::Cancelled->value]);
        if ($task !== null) {
            $query->whereKey($task->id);
        }

        $created = 0;
        foreach ($query->get() as $recurring) {
            $created += $this->materializeTask($recurring, $start, $end);
        }

        return $created;
    }

    public function materializeTask(Task $task, Carbon $start, Carbon $end): int
    {
        if ($task->recurrence_frequency === null) {
            return 0;
        }

        $mode = $task->recurrence_mode ?? TaskRecurrenceMode::FixedCalendar;
        if ($mode === TaskRecurrenceMode::AfterCompletion) {
            // After-completion series only exists after each completion; the
            // pending occurrence is created by complete/finalize.
            return 0;
        }

        $this->ensureInitialOccurrence($task);

        $cursor = ($task->recurrence_starts_at ?? $task->due_date ?? $start)->copy()->startOfDay();
        if ($cursor->gt($end)) {
            return 0;
        }

        $created = 0;
        $guard = 0;
        while ($guard < 4000) {
            $guard++;
            if ($cursor->gte($start) && $cursor->lte($end)) {
                $exists = TaskOccurrence::query()
                    ->where('task_id', $task->id)
                    ->whereDate('due_date', $cursor->toDateString())
                    ->exists();
                if (! $exists) {
                    $this->ensureOccurrenceForDate($task, $cursor->copy());
                    $created++;
                }
            }

            if ($cursor->gt($end)) {
                break;
            }

            $next = $this->calculator->nextFixedDate($task, $cursor);
            if ($next === null) {
                break;
            }
            $cursor = $next;
        }

        return $created;
    }

    public function advanceAfterCompletion(Task $task, TaskOccurrence $occurrence): ?TaskOccurrence
    {
        if ($task->recurrence_frequency === null) {
            return null;
        }

        $mode = $task->recurrence_mode ?? TaskRecurrenceMode::FixedCalendar;
        $completedAt = $occurrence->completed_at ?? Carbon::now();
        $nextDate = $mode === TaskRecurrenceMode::AfterCompletion
            ? $this->calculator->nextAfterCompletion($task, $completedAt)
            : $this->calculator->nextFixedDate($task, $occurrence->due_date);

        if ($nextDate === null) {
            $task->update(['recurrence_next_at' => null]);

            return null;
        }

        $dueTime = $task->due_time ?? $occurrence->due_time;
        $next = $this->ensureOccurrenceForDate($task, $nextDate, $dueTime);
        $task->update([
            'due_date' => $nextDate->toDateString(),
            'recurrence_next_at' => Carbon::parse($nextDate->toDateString().' '.($dueTime ?? '00:00:00')),
        ]);

        return $next;
    }

    public function currentOrInitial(Task $task): ?TaskOccurrence
    {
        $occurrence = $this->ensureInitialOccurrence($task);

        return $occurrence;
    }

    private function syncOccurrenceSteps(Task $task, TaskOccurrence $occurrence): void
    {
        foreach ($task->checklistSteps()->get() as $step) {
            $occurrence->occurrenceSteps()->firstOrCreate(
                ['checklist_step_id' => $step->id],
                ['completed_at' => null, 'completed_by_member_id' => null],
            );
        }
    }

    private function syncNextAt(Task $task, TaskOccurrence $occurrence): void
    {
        if ($task->recurrence_frequency === null) {
            return;
        }
        $mode = $task->recurrence_mode ?? TaskRecurrenceMode::FixedCalendar;
        if ($mode === TaskRecurrenceMode::AfterCompletion) {
            return;
        }
        $task->update([
            'recurrence_next_at' => Carbon::parse(
                $occurrence->due_date->toDateString().' '.($occurrence->due_time ?? '00:00:00')
            ),
        ]);
    }
}
