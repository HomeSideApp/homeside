<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceStep;

/**
 * Computes routine/task execution progress globally and per member.
 */
final class TaskExecutionProgress
{
    /** @return array<string, mixed> */
    public function forTask(Task $task, ?TaskOccurrence $occurrence = null): array
    {
        $occurrence ??= TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->orderBy('due_date')
            ->first();
        if ($occurrence === null) {
            $occurrence = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->orderByDesc('due_date')
                ->first();
        }

        $steps = $task->checklistSteps()->with('assignedMember.user')->get();
        $progressRows = $occurrence !== null
            ? TaskOccurrenceStep::query()->where('occurrence_id', $occurrence->id)->get()->keyBy('checklist_step_id')
            : collect();

        $completed = [];
        $pending = [];
        foreach ($steps as $step) {
            $row = $progressRows->get($step->id);
            $item = [
                'id' => $step->id,
                'title' => $step->title,
                'instructions' => $step->instructions,
                'assigned_member_id' => $step->assigned_member_id,
                'assigned_member_name' => $step->assignedMember?->user?->name,
                'estimated_minutes' => $step->estimated_minutes,
                'is_required' => $step->is_required,
                'position' => $step->position,
                'completed_at' => $row?->completed_at?->toDateTimeString(),
                'completed_by_member_id' => $row?->completed_by_member_id,
                'completed' => $row?->completed_at !== null,
            ];
            if ($row?->completed_at !== null) {
                $completed[] = $item;
            } else {
                $pending[] = $item;
            }
        }

        $inProgress = [];
        if ($occurrence?->status === TaskOccurrenceStatus::InProgress
            && $task->execution_mode === TaskExecutionMode::Sequential
            && $pending !== []) {
            $inProgress[] = array_shift($pending);
        } elseif ($occurrence?->status === TaskOccurrenceStatus::InProgress && $pending !== []) {
            $inProgress = $pending;
            $pending = [];
        }

        $total = $steps->count();
        $completedCount = count($completed);
        $remainingMinutes = 0;
        foreach ($pending as $step) {
            $remainingMinutes += (int) ($step['estimated_minutes'] ?? 0);
        }
        foreach ($inProgress as $step) {
            $remainingMinutes += (int) ($step['estimated_minutes'] ?? 0);
        }

        $memberStats = [];
        foreach ($steps as $step) {
            $memberId = $step->assigned_member_id ?? '__unassigned';
            if (! isset($memberStats[$memberId])) {
                $memberStats[$memberId] = [
                    'member_id' => $step->assigned_member_id,
                    'member_name' => $step->assignedMember?->user?->name,
                    'total' => 0,
                    'completed' => 0,
                ];
            }
            $memberStats[$memberId]['total']++;
            $row = $progressRows->get($step->id);
            if ($row?->completed_at !== null) {
                $memberStats[$memberId]['completed']++;
            }
        }
        $members = array_values(array_map(static function (array $stat): array {
            $stat['percent'] = (int) round(($stat['completed'] / $stat['total']) * 100);

            return $stat;
        }, $memberStats));

        return [
            'occurrence_id' => $occurrence?->id,
            'occurrence_status' => $occurrence?->status?->value,
            'total' => $total,
            'completed' => $completedCount,
            'remaining' => $total - $completedCount,
            'percent' => $total > 0 ? (int) round(($completedCount / $total) * 100) : 0,
            'remaining_minutes' => $remainingMinutes,
            'members' => $members,
            'groups' => [
                'pending' => $pending,
                'in_progress' => $inProgress,
                'completed' => $completed,
            ],
        ];
    }
}
