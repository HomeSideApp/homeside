<?php

namespace App\Http\Controllers\Web\Tasks\Concerns;

use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskCommentQuery;
use App\Services\Tasks\TaskExecutionProgress;
use App\Services\Tasks\TaskMaterialAvailability;
use App\Services\Tasks\TasksWebProps;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Shared household scoping, relation loading and toast helpers for task web controllers.
 */
trait InteractsWithTasksWeb
{
    protected function props(): TasksWebProps
    {
        return app(TasksWebProps::class);
    }

    protected function user(Request $request): User
    {
        return $this->authenticatedUser($request);
    }

    protected function assertHouseholdOwns(Household $household, ?string $householdId): void
    {
        abort_unless($householdId === $household->id, 404);
    }

    protected function assertTaskBelongsToHousehold(Household $household, Task $task): void
    {
        $this->assertHouseholdOwns($household, $task->household_id);
    }

    protected function assertIncidentBelongsToHousehold(Household $household, Incident $incident): void
    {
        $this->assertHouseholdOwns($household, $incident->household_id);
    }

    protected function assertOccurrenceBelongsToHousehold(Household $household, TaskOccurrence $occurrence): void
    {
        $this->assertHouseholdOwns($household, $occurrence->household_id);
    }

    protected function flashToast(string $message, string $type = 'success'): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }

    protected function activeOccurrence(Task $task, ?string $occurrenceId = null): ?TaskOccurrence
    {
        if ($occurrenceId !== null) {
            return TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereKey($occurrenceId)
                ->first();
        }

        return TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', ['pending', 'in_progress', 'paused'])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->first()
            ?? TaskOccurrence::query()->where('task_id', $task->id)->orderByDesc('due_date')->first();
    }

    protected function loadTaskDetail(Task $task, ?string $occurrenceId = null): Task
    {
        $task->load([
            'assignedMember.user',
            'createdByMember.user',
            'inventoryItem',
            'location',
            'professionalContact',
            'economicTransaction',
            'incident',
            'incidents',
            'template',
            'checklistSteps.assignedMember.user',
            'checklistSteps.completedByMember.user',
            'materials.inventoryItem.units',
            'rotation.members.member.user',
            'documents.uploadedByMember.user',
            'reminderRules.recipients.member.user',
            'occurrences.assignedMember.user',
            'occurrences.completedByMember.user',
            'occurrences.paidByMember.user',
            'occurrences.economicTransaction',
            'occurrences.occurrenceSteps.checklistStep',
            'occurrences.occurrenceSteps.completedByMember.user',
            'occurrences.materials',
            'occurrences.photos',
            'comments.authorMember.user',
            'comments.replies.authorMember.user',
        ]);

        if ($task->relationLoaded('occurrences')) {
            $occurrence = $this->activeOccurrence($task, $occurrenceId);
            $task->setRelation('activeOccurrence', $occurrence);
            if ($occurrence !== null) {
                $occurrence->load([
                    'assignedMember.user',
                    'completedByMember.user',
                    'paidByMember.user',
                    'economicTransaction',
                    'occurrenceSteps.checklistStep',
                    'occurrenceSteps.completedByMember.user',
                    'materials',
                    'photos',
                ]);
                $task->setAttribute('execution_progress', app(TaskExecutionProgress::class)->forTask($task, $occurrence));
            }
        }

        return $task;
    }

    protected function loadIncidentDetail(Incident $incident): Incident
    {
        return $incident->load([
            'inventoryItem',
            'location',
            'economicTransaction',
            'createdByMember.user',
            'resolvedByMember.user',
            'photos.uploadedByMember.user',
            'statusHistory.changedByMember.user',
            'tasks',
            'comments.authorMember.user',
            'comments.replies.authorMember.user',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function taskDetailProps(Request $request, Household $household, Task $task, string $component, string $title, ?string $occurrenceId = null): array
    {
        $user = $this->user($request);
        $task = $this->loadTaskDetail($task, $occurrenceId);
        $props = $this->props();
        $occurrence = $task->getRelation('activeOccurrence');
        $progress = app(TaskExecutionProgress::class)->forTask($task, $occurrence instanceof TaskOccurrence ? $occurrence : null);

        return [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => $title]])),
            'task' => (new TaskResource($task))->resolve($request),
            'occurrence' => $occurrence instanceof TaskOccurrence
                ? (new TaskOccurrenceResource($occurrence))->resolve($request)
                : null,
            'progress' => $progress,
            'materials' => app(TaskMaterialAvailability::class)->forTask($task),
            'comments' => app(TaskCommentQuery::class)->forTask($task),
            'options' => $props->formOptions($household, $user, $request, true),
        ];
    }
}
