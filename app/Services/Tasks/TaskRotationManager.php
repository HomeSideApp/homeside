<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\HouseholdMember;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskRotation;
use Illuminate\Validation\ValidationException;

/**
 * Maintains ordered rotation members and the current turn pointer.
 */
final class TaskRotationManager
{
    /**
     * @param  list<string>  $memberIds
     */
    public function syncRotation(Task $task, array $memberIds): ?TaskRotation
    {
        $memberIds = array_values(array_unique(array_filter($memberIds, fn (string $id): bool => $id !== '')));

        if ($memberIds === []) {
            TaskRotation::query()->where('task_id', $task->id)->delete();

            return null;
        }

        $validCount = HouseholdMember::query()
            ->where('household_id', $task->household_id)
            ->whereIn('id', $memberIds)
            ->count();
        if ($validCount !== count($memberIds)) {
            throw ValidationException::withMessages([
                'rotation.member_ids' => 'Every rotation member must belong to this household.',
            ]);
        }

        $rotation = TaskRotation::query()->updateOrCreate(
            ['task_id' => $task->id],
            ['household_id' => $task->household_id, 'next_member_id' => $memberIds[0]],
        );

        $rotation->members()->delete();
        foreach ($memberIds as $position => $memberId) {
            $rotation->members()->create([
                'household_member_id' => $memberId,
                'position' => $position,
            ]);
        }

        $rotation->update(['next_member_id' => $memberIds[0]]);

        return $rotation->refresh()->load('members');
    }

    public function advance(Task $task): void
    {
        $rotation = TaskRotation::query()
            ->where('task_id', $task->id)
            ->with('members')
            ->first();
        if ($rotation === null || $rotation->members->isEmpty()) {
            return;
        }

        $members = $rotation->members->values();
        $current = $rotation->next_member_id ?? $task->assigned_member_id;
        $index = null;
        foreach ($members as $i => $member) {
            if ($member->household_member_id === $current) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            $index = -1;
        }

        $next = $members->get(($index + 1) % $members->count());
        if ($next === null) {
            return;
        }

        $rotation->update(['next_member_id' => $next->household_member_id]);
        $task->update(['assigned_member_id' => $next->household_member_id]);
        TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->update(['assigned_member_id' => $next->household_member_id]);
    }

    public function reassign(Task $task, string $memberId): void
    {
        $rotation = TaskRotation::query()
            ->where('task_id', $task->id)
            ->with('members')
            ->first();
        if ($rotation !== null && $rotation->members->contains(fn ($member): bool => $member->household_member_id === $memberId)) {
            $rotation->update(['next_member_id' => $memberId]);
        }

        $task->update(['assigned_member_id' => $memberId]);
        TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->update(['assigned_member_id' => $memberId]);
    }

    /** @return list<string> */
    public function memberIds(Task $task): array
    {
        $rotation = TaskRotation::query()
            ->where('task_id', $task->id)
            ->with('members')
            ->first();
        if ($rotation === null) {
            return [];
        }

        $ids = [];
        foreach ($rotation->members as $member) {
            $ids[] = $member->household_member_id;
        }

        return $ids;
    }
}
