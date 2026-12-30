<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TaskRotationManager;
use App\Services\Tasks\TasksGuard;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Completes a task occurrence, advancing rotations and the recurrence series.
 */
final class CompleteTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskRotationManager $rotations,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    public function execute(
        Task $task,
        User $actor,
        ?string $occurrenceId = null,
        ?CarbonInterface $completedAt = null,
        ?string $notes = null,
    ): TaskOccurrence {
        $household = $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $actor, $occurrenceId, $completedAt, $notes, $household): TaskOccurrence {
            $task->refresh();
            if (in_array($task->state, [TaskState::Archived, TaskState::Cancelled], true)) {
                throw ValidationException::withMessages(['task' => 'Archived or cancelled tasks cannot be completed.']);
            }

            $occurrence = $this->resolveOccurrence($task, $occurrenceId);
            if ($occurrence->status === TaskOccurrenceStatus::Completed) {
                return $occurrence->refresh()->load('task');
            }

            $member = $this->guard->member($actor, $household);
            $moment = $completedAt !== null ? Carbon::instance($completedAt) : Carbon::now();
            $occurrence->update([
                'status' => TaskOccurrenceStatus::Completed,
                'completed_at' => $moment,
                'completed_by_member_id' => $member?->id,
                'paused_at' => null,
                'notes' => $notes ?? $occurrence->notes,
            ]);

            $this->rotations->advance($task->refresh());

            if ($task->recurrence_frequency !== null) {
                $next = $this->occurrences->advanceAfterCompletion($task->refresh(), $occurrence->refresh());
                if ($next !== null) {
                    $task->update([
                        'state' => TaskState::Pending,
                        'completed_at' => null,
                        'paused_at' => null,
                    ]);
                } else {
                    $task->update([
                        'state' => TaskState::Completed,
                        'completed_at' => $moment,
                        'paused_at' => null,
                    ]);
                }
            } elseif ($task->kind === TaskKind::Routine && $task->routine_mode === TaskRoutineMode::OnDemand) {
                $task->update([
                    'state' => TaskState::Pending,
                    'completed_at' => null,
                    'paused_at' => null,
                ]);
            } else {
                $task->update([
                    'state' => TaskState::Completed,
                    'completed_at' => $moment,
                    'paused_at' => null,
                ]);
            }

            return $occurrence->refresh()->load('task');
        });
    }

    private function resolveOccurrence(Task $task, ?string $occurrenceId): TaskOccurrence
    {
        if ($occurrenceId !== null) {
            $occurrence = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereKey($occurrenceId)
                ->first();
            if ($occurrence === null) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }

            return $occurrence;
        }

        $occurrence = $this->occurrences->ensureInitialOccurrence($task);
        if ($occurrence !== null) {
            return $occurrence;
        }

        return $this->occurrences->ensureOccurrenceForDate(
            $task,
            $task->due_date ?? Carbon::today(),
            $task->due_time,
        );
    }
}
