<?php

namespace App\Http\Controllers\Api\V1\Tasks\Concerns;

use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\User;
use App\Services\Tasks\TaskExecutionProgress;
use Illuminate\Http\Request;

/**
 * Shared household scoping and eager loading for task API controllers.
 */
trait InteractsWithTasksApi
{
    protected function user(Request $request): User
    {
        return $this->authenticatedUser($request);
    }

    protected function assertHouseholdMatches(Household $household, ?string $householdId): void
    {
        abort_unless($householdId === $household->id, 404, 'Resource not found.');
    }

    protected function assertTaskBelongsToHousehold(Household $household, Task $task): void
    {
        $this->assertHouseholdMatches($household, $task->household_id);
    }

    protected function assertIncidentBelongsToHousehold(Household $household, Incident $incident): void
    {
        $this->assertHouseholdMatches($household, $incident->household_id);
    }

    protected function loadTaskSummary(Task $task): Task
    {
        return $task->load([
            'assignedMember.user',
            'inventoryItem',
            'location',
            'professionalContact',
            'economicTransaction',
            'incident',
            'rotation.members.member.user',
        ]);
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

    protected function activeOccurrence(Task $task, ?string $occurrenceId = null): ?TaskOccurrence
    {
        if ($occurrenceId !== null) {
            return TaskOccurrence::query()->where('task_id', $task->id)->whereKey($occurrenceId)->first();
        }

        return TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', ['pending', 'in_progress', 'paused'])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->first()
            ?? TaskOccurrence::query()->where('task_id', $task->id)->orderByDesc('due_date')->first();
    }

    protected function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
