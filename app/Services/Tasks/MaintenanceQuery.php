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
 * Maintenance tab KPIs, scheduled/in-progress rows, open incidents and annual
 * real-cost aggregate in minor units.
 */
final class MaintenanceQuery
{
    public function __construct(private readonly TasksGuard $guard) {}

    /** @return array<string, mixed> */
    public function dashboard(
        Household|string $household,
        ?User $actor = null,
        ?CarbonInterface $today = null,
    ): array {
        $householdModel = $actor !== null
            ? $this->guard->assertRead($actor, $household)
            : $this->guard->resolveHousehold($household);
        $day = $today !== null ? Carbon::instance($today)->startOfDay() : Carbon::now()->startOfDay();
        $todayString = $day->toDateString();
        $year = $day->year;

        $occurrences = TaskOccurrence::query()
            ->where('household_id', $householdModel->id)
            ->whereHas('task', fn ($task) => $task->where('kind', TaskKind::Maintenance->value))
            ->with(['task.professionalContact', 'task.inventoryItem', 'task.location', 'assignedMember.user'])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->get();

        $active = $occurrences->filter(fn (TaskOccurrence $o): bool => in_array($o->status, [
            TaskOccurrenceStatus::Pending,
            TaskOccurrenceStatus::InProgress,
            TaskOccurrenceStatus::Paused,
        ], true));
        $completed = $occurrences->filter(fn (TaskOccurrence $o): bool => $o->status === TaskOccurrenceStatus::Completed);

        $upcoming = $active->filter(fn (TaskOccurrence $o): bool => $o->due_date->toDateString() >= $todayString
            && $o->due_date->toDateString() <= $day->copy()->addDays(30)->toDateString())->count();
        $overdue = $active->filter(fn (TaskOccurrence $o): bool => $o->due_date->toDateString() < $todayString)->count();
        $annualCost = $completed->filter(fn (TaskOccurrence $o): bool => $o->completed_at !== null
            && $o->completed_at->year === $year)->sum(fn (TaskOccurrence $o): int => (int) ($o->real_cost_minor ?? 0));

        $openIncidentQuery = Incident::query()
            ->where('household_id', $householdModel->id)
            ->where('status', IncidentStatus::Open->value);
        $openIncidents = (clone $openIncidentQuery)
            ->with(['inventoryItem', 'location'])
            ->orderByDesc('detected_on')
            ->orderByDesc('id')
            ->get();
        $outOfService = $openIncidents->filter(fn (Incident $incident): bool => $incident->operational_status->value === 'out_of_service')->count();

        $rows = $active->map(function (TaskOccurrence $occurrence) use ($todayString): array {
            $task = $occurrence->task;
            $badge = match (true) {
                $occurrence->status === TaskOccurrenceStatus::InProgress => 'in_progress',
                $occurrence->due_date->toDateString() < $todayString => 'overdue',
                $occurrence->due_date->toDateString() === $todayString => 'today',
                default => 'upcoming',
            };

            return [
                'occurrence_id' => $occurrence->id,
                'task_id' => $task->id,
                'title' => $task->title,
                'maintenance_type' => $task->maintenance_type?->value,
                'due_date' => $occurrence->due_date->toDateString(),
                'due_time' => $occurrence->due_time,
                'status' => $occurrence->status->value,
                'badge' => $badge,
                'assigned_member_id' => $occurrence->assigned_member_id,
                'assigned_member_name' => $occurrence->assignedMember?->user?->name,
                'professional_contact_id' => $task->professional_contact_id,
                'professional_contact_name' => $task->professionalContact?->display_name,
                'estimated_minor' => $task->budget_minor,
                'currency' => $task->currency,
                'inventory_item_id' => $task->inventory_item_id,
                'inventory_item_name' => $task->inventoryItem?->name,
                'location_id' => $task->location_id,
            ];
        })->values()->all();

        return [
            'year' => $year,
            'today' => $todayString,
            'kpis' => [
                'upcoming' => $upcoming,
                'overdue' => $overdue,
                'open_incidents' => $openIncidents->count(),
                'out_of_service' => $outOfService,
                'completed' => $completed->count(),
                'annual_cost_minor' => (int) $annualCost,
            ],
            'rows' => $rows,
            'open_incidents' => $openIncidents->map(fn (Incident $incident): array => [
                'id' => $incident->id,
                'number' => $incident->number,
                'title' => $incident->title,
                'severity' => $incident->severity->value,
                'operational_status' => $incident->operational_status->value,
                'detected_on' => $incident->detected_on->toDateString(),
                'inventory_item_id' => $incident->inventory_item_id,
                'inventory_item_name' => $incident->inventoryItem?->name,
                'location_id' => $incident->location_id,
                'location_name' => $incident->location?->name,
            ])->values()->all(),
        ];
    }
}
