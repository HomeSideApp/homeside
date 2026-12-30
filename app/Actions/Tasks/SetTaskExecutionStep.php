<?php

namespace App\Actions\Tasks;

use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskOccurrenceStep;
use App\Models\User;
use App\Services\Tasks\TaskExecutionResolver;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Completes or reopens a checklist step for a task/routine occurrence,
 * enforcing sequential order when the task requires it.
 */
final class SetTaskExecutionStep
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskExecutionResolver $executions,
    ) {}

    public function execute(
        Task $task,
        string $stepId,
        User $actor,
        ?bool $completed = null,
        ?string $occurrenceId = null,
    ): TaskOccurrenceStep {
        $household = $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $stepId, $actor, $completed, $occurrenceId, $household): TaskOccurrenceStep {
            $task->refresh();
            $step = $task->checklistSteps()->whereKey($stepId)->first();
            if ($step === null) {
                throw ValidationException::withMessages([
                    'step' => __('tasks.validation.step_not_in_task'),
                ]);
            }

            $occurrence = $this->executions->resolve($task, $occurrenceId);
            $this->executions->assertMutable($occurrence);

            $occurrenceStep = $occurrence->occurrenceSteps()->firstOrCreate(
                ['checklist_step_id' => $step->id],
                ['completed_at' => null, 'completed_by_member_id' => null],
            );
            $target = $completed ?? $occurrenceStep->completed_at === null;

            if ($target && $task->execution_mode === TaskExecutionMode::Sequential) {
                $previousSteps = $task->checklistSteps()
                    ->where('position', '<', $step->position)
                    ->pluck('id');
                foreach ($previousSteps as $previousId) {
                    $previous = $occurrence->occurrenceSteps()->where('checklist_step_id', $previousId)->first();
                    if ($previous?->completed_at === null) {
                        throw ValidationException::withMessages([
                            'step' => __('tasks.validation.sequential_step'),
                        ]);
                    }
                }
            }

            $member = $this->guard->member($actor, $household);
            if ($target) {
                if ($occurrence->status !== TaskOccurrenceStatus::InProgress) {
                    $occurrence->update([
                        'status' => TaskOccurrenceStatus::InProgress,
                        'started_at' => $occurrence->started_at ?? Carbon::now(),
                        'paused_at' => null,
                    ]);
                }
                if ($task->state !== TaskState::InProgress) {
                    $task->update(['state' => TaskState::InProgress, 'paused_at' => null]);
                }
                $occurrenceStep->update([
                    'completed_at' => Carbon::now(),
                    'completed_by_member_id' => $member?->id,
                ]);
                $step->update([
                    'completed_at' => Carbon::now(),
                    'completed_by_member_id' => $member?->id,
                ]);
            } else {
                $occurrenceStep->update([
                    'completed_at' => null,
                    'completed_by_member_id' => null,
                ]);
                $step->update([
                    'completed_at' => null,
                    'completed_by_member_id' => null,
                ]);
            }

            return $occurrenceStep->refresh()->load(['checklistStep', 'completedByMember']);
        });
    }
}
