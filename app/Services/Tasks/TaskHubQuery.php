<?php

namespace App\Services\Tasks;

use App\Enums\IncidentStatus;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Household;
use App\Models\Incident;
use App\Models\TaskOccurrence;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Hub (Centro principal) KPI, chip/search filtered list and right rail queries.
 */
final class TaskHubQuery
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskMaterialAvailability $availability,
        private readonly TaskExecutionProgress $progress,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function summary(
        Household|string $household,
        array $filters = [],
        ?User $actor = null,
        ?CarbonInterface $today = null,
    ): array {
        $householdModel = $actor !== null
            ? $this->guard->assertRead($actor, $household)
            : $this->guard->resolveHousehold($household);
        $day = $today !== null ? Carbon::instance($today)->startOfDay() : Carbon::now()->startOfDay();
        $todayString = $day->toDateString();
        $memberId = $actor !== null ? $this->guard->member($actor, $householdModel)?->id : null;

        $occurrences = TaskOccurrence::query()
            ->where('household_id', $householdModel->id)
            ->whereNotIn('status', [
                TaskOccurrenceStatus::Cancelled->value,
                TaskOccurrenceStatus::Skipped->value,
            ])
            ->with([
                'task.checklistSteps',
                'task.materials.inventoryItem.units',
                'task.rotation',
                'task.inventoryItem',
                'assignedMember.user',
            ])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->orderBy('id')
            ->get();

        $activeStatuses = [
            TaskOccurrenceStatus::Pending,
            TaskOccurrenceStatus::InProgress,
            TaskOccurrenceStatus::Paused,
        ];

        $active = $occurrences->filter(fn (TaskOccurrence $occurrence): bool => in_array($occurrence->status, $activeStatuses, true));
        $completed = $occurrences->filter(fn (TaskOccurrence $occurrence): bool => $occurrence->status === TaskOccurrenceStatus::Completed);

        $kpis = [
            'today' => $active->filter(fn (TaskOccurrence $o): bool => $o->due_date->toDateString() === $todayString)->count(),
            'pending' => $active->count(),
            'overdue' => $active->filter(fn (TaskOccurrence $o): bool => $o->due_date->toDateString() < $todayString)->count(),
            'completed' => $completed->count(),
            'upcoming_maintenance' => $active->filter(fn (TaskOccurrence $o): bool => $o->task->kind === TaskKind::Maintenance
                && $o->due_date->toDateString() >= $todayString
                && $o->due_date->toDateString() <= $day->copy()->addDays(30)->toDateString())->count(),
        ];

        $chip = isset($filters['chip']) && is_string($filters['chip']) && $filters['chip'] !== ''
            ? $filters['chip']
            : 'all';
        $search = isset($filters['search']) && is_string($filters['search']) ? trim($filters['search']) : '';
        $category = isset($filters['category']) && is_string($filters['category']) ? trim($filters['category']) : '';
        $assigned = $filters['assigned_member_id'] ?? $filters['responsible_member_id'] ?? null;

        $listSource = $chip === 'completed' ? $completed : $active;

        $items = $listSource->map(fn (TaskOccurrence $occurrence): array => $this->mapItem($occurrence))
            ->filter(function (array $item) use ($chip, $search, $category, $assigned, $memberId, $todayString): bool {
                if ($chip === 'today' && $item['due_date'] !== $todayString) {
                    return false;
                }
                if ($chip === 'upcoming' && $item['due_date'] <= $todayString) {
                    return false;
                }
                if ($chip === 'mine' && $item['assigned_member_id'] !== $memberId) {
                    return false;
                }
                if ($chip === 'routines' && $item['kind'] !== TaskKind::Routine->value) {
                    return false;
                }
                if ($chip === 'maintenance' && $item['kind'] !== TaskKind::Maintenance->value) {
                    return false;
                }
                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $item['title'],
                        $item['category'],
                        $item['assigned_member_name'],
                        $item['inventory_item_name'],
                        $item['description'],
                    ])));
                    if (! str_contains($haystack, $needle)) {
                        return false;
                    }
                }
                if ($category !== '' && $item['category'] !== $category) {
                    return false;
                }
                if (is_string($assigned) && $assigned !== '' && $item['assigned_member_id'] !== $assigned) {
                    return false;
                }

                return true;
            })
            ->values();

        $groups = ['overdue' => [], 'today' => [], 'upcoming' => []];
        foreach ($items as $item) {
            if ($chip === 'completed') {
                $groups['upcoming'][] = $item;
            } elseif ($item['due_date'] < $todayString) {
                $groups['overdue'][] = $item;
            } elseif ($item['due_date'] === $todayString) {
                $groups['today'][] = $item;
            } else {
                $groups['upcoming'][] = $item;
            }
        }

        $routineOccurrence = $active->first(fn (TaskOccurrence $o): bool => $o->task->kind === TaskKind::Routine
            && $o->status === TaskOccurrenceStatus::InProgress);
        $nextMaintenanceOccurrence = $active
            ->filter(fn (TaskOccurrence $o): bool => $o->task->kind === TaskKind::Maintenance && $o->due_date->toDateString() >= $todayString)
            ->sortBy(fn (TaskOccurrence $o): string => $o->due_date->toDateString().' '.($o->due_time ?? '00:00:00'))
            ->first();

        $openIncidentQuery = Incident::query()->where('household_id', $householdModel->id)->where('status', IncidentStatus::Open->value);

        return [
            'today' => $todayString,
            'kpis' => $kpis,
            'chip' => $chip,
            'total' => $items->count(),
            'items' => $items->all(),
            'groups' => $groups,
            'right_rail' => [
                'routine_in_progress' => $routineOccurrence !== null ? array_merge(
                    $this->mapItem($routineOccurrence),
                    ['progress' => $this->progress->forTask($routineOccurrence->task, $routineOccurrence)],
                ) : null,
                'next_maintenance' => $nextMaintenanceOccurrence !== null ? $this->mapItem($nextMaintenanceOccurrence) : null,
                'open_incidents' => (clone $openIncidentQuery)->count(),
                'out_of_service_incidents' => (clone $openIncidentQuery)->where('operational_status', 'out_of_service')->count(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function mapItem(TaskOccurrence $occurrence): array
    {
        $task = $occurrence->task;

        return [
            'id' => $occurrence->id,
            'occurrence_id' => $occurrence->id,
            'task_id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'kind' => $task->kind->value,
            'category' => $task->category?->value,
            'priority' => $task->priority->value,
            'due_date' => $occurrence->due_date->toDateString(),
            'due_time' => $occurrence->due_time,
            'status' => $occurrence->status->value,
            'assigned_member_id' => $occurrence->assigned_member_id,
            'assigned_member_name' => $occurrence->assignedMember?->user?->name,
            'recurrence' => $task->recurrence_frequency !== null,
            'recurrence_frequency' => $task->recurrence_frequency?->value,
            'missing_consumable' => $this->availability->taskHasMissingConsumable($task),
            'is_routine' => $task->kind === TaskKind::Routine,
            'rotation' => $task->rotation !== null,
            'inventory_item_id' => $task->inventory_item_id,
            'inventory_item_name' => $task->inventoryItem?->name,
            'estimated_minutes' => $task->estimated_minutes,
        ];
    }
}
