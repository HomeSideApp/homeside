<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\TaskOccurrence;
use App\Models\TaskRotation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Family responsibilities workload per member and active rotation turn previews.
 */
final class FamilyResponsibilityQuery
{
    public function __construct(private readonly TasksGuard $guard) {}

    /** @return array<string, mixed> */
    public function dashboard(
        Household|string $household,
        string $period = 'week',
        ?User $actor = null,
        ?CarbonInterface $today = null,
    ): array {
        $householdModel = $actor !== null
            ? $this->guard->assertRead($actor, $household)
            : $this->guard->resolveHousehold($household);
        $day = $today !== null ? Carbon::instance($today)->startOfDay() : Carbon::now()->startOfDay();
        $todayString = $day->toDateString();

        if ($period === 'month') {
            $start = $day->copy()->startOfMonth();
            $end = $day->copy()->endOfMonth()->startOfDay();
        } else {
            $period = 'week';
            $start = $day->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addDays(6);
        }

        $members = HouseholdMember::query()
            ->where('household_id', $householdModel->id)
            ->with('user')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $occurrences = TaskOccurrence::query()
            ->where('household_id', $householdModel->id)
            ->with('task')
            ->get();

        $activeStatuses = [
            TaskOccurrenceStatus::Pending,
            TaskOccurrenceStatus::InProgress,
            TaskOccurrenceStatus::Paused,
        ];

        $memberRows = [];
        foreach ($members as $member) {
            $mine = $occurrences->where('assigned_member_id', $member->id);
            $pendingOccurrences = $mine->filter(fn (TaskOccurrence $o): bool => in_array($o->status, $activeStatuses, true)
                && $o->due_date->toDateString() >= $start->toDateString()
                && $o->due_date->toDateString() <= $end->toDateString());
            $completedOccurrences = $mine->filter(fn (TaskOccurrence $o): bool => $o->status === TaskOccurrenceStatus::Completed
                && $o->completed_at !== null
                && $o->completed_at->toDateString() >= $start->toDateString()
                && $o->completed_at->toDateString() <= $end->toDateString());

            $estimated = (int) $pendingOccurrences->sum(fn (TaskOccurrence $o): int => (int) ($o->task->estimated_minutes ?? 0))
                + (int) $completedOccurrences->sum(fn (TaskOccurrence $o): int => (int) ($o->task->estimated_minutes ?? 0));

            $nextOccurrence = $mine->filter(fn (TaskOccurrence $o): bool => in_array($o->status, $activeStatuses, true)
                && $o->due_date->toDateString() >= $todayString)
                ->sortBy(fn (TaskOccurrence $o): string => $o->due_date->toDateString().' '.($o->due_time ?? '00:00:00'))
                ->first();

            $memberRows[] = [
                'member_id' => $member->id,
                'name' => $member->user?->name,
                'estimated_minutes' => $estimated,
                'pending' => $pendingOccurrences->count(),
                'completed' => $completedOccurrences->count(),
                'next_task' => $nextOccurrence !== null ? [
                    'task_id' => $nextOccurrence->task_id,
                    'occurrence_id' => $nextOccurrence->id,
                    'title' => $nextOccurrence->task->title,
                    'due_date' => $nextOccurrence->due_date->toDateString(),
                    'due_time' => $nextOccurrence->due_time,
                    'due_at' => $nextOccurrence->due_date->toDateString().' '.($nextOccurrence->due_time !== null ? substr($nextOccurrence->due_time, 0, 5) : '00:00'),
                ] : null,
            ];
        }

        $rotations = TaskRotation::query()
            ->where('household_id', $householdModel->id)
            ->whereHas('task', fn ($task) => $task->whereNotIn('state', [TaskState::Archived->value, TaskState::Cancelled->value]))
            ->with(['task', 'members.member.user'])
            ->orderBy('created_at')
            ->get()
            ->map(function (TaskRotation $rotation) use ($day): array {
                $memberIds = $rotation->members->pluck('household_member_id')->values()->all();
                $names = [];
                foreach ($rotation->members as $member) {
                    $names[$member->household_member_id] = $member->member->user?->name;
                }
                $pointer = $rotation->next_member_id ?? ($memberIds[0] ?? null);
                $startIndex = $pointer !== null ? array_search($pointer, $memberIds, true) : false;
                if ($startIndex === false) {
                    $startIndex = 0;
                }
                $turns = [];
                $count = max(count($memberIds), 2);
                for ($i = 0; $i < $count; $i++) {
                    $memberId = $memberIds[($startIndex + $i) % max(count($memberIds), 1)] ?? null;
                    if ($memberId === null) {
                        break;
                    }
                    $slot = $i === 0 ? 'today' : ($i === 1 ? 'tomorrow' : 'upcoming');
                    $turns[] = [
                        'slot' => $slot,
                        'date' => $day->copy()->addDays($i)->toDateString(),
                        'member_id' => $memberId,
                        'member_name' => $names[$memberId] ?? null,
                    ];
                }

                return [
                    'id' => $rotation->id,
                    'task_id' => $rotation->task_id,
                    'title' => $rotation->task->title,
                    'next_member_id' => $rotation->next_member_id,
                    'member_ids' => $memberIds,
                    'turns' => $turns,
                ];
            })
            ->values()
            ->all();

        return [
            'period' => [
                'type' => $period,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'members' => $memberRows,
            'rotations' => $rotations,
        ];
    }
}
