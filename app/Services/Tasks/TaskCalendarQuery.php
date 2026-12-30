<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Household;
use App\Models\TaskOccurrence;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Calendar queries over task occurrences (month/week/day/agenda) with lazy
 * materialization of fixed-calendar recurring series.
 */
final class TaskCalendarQuery
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function forRange(
        Household|string $household,
        CarbonInterface $start,
        CarbonInterface $end,
        array $filters = [],
        ?User $actor = null,
    ): array {
        $householdModel = $actor !== null
            ? $this->guard->assertRead($actor, $household)
            : $this->guard->resolveHousehold($household);
        $startDate = Carbon::instance($start)->startOfDay();
        $endDate = Carbon::instance($end)->startOfDay();

        $this->occurrences->materializeForRange($householdModel, $startDate, $endDate);

        $type = isset($filters['type']) && is_string($filters['type']) ? $filters['type'] : 'all';
        $category = isset($filters['category']) && is_string($filters['category']) ? $filters['category'] : null;
        $memberId = isset($filters['assigned_member_id']) && is_string($filters['assigned_member_id'])
            ? $filters['assigned_member_id']
            : null;

        $query = TaskOccurrence::query()
            ->where('household_id', $householdModel->id)
            ->whereDate('due_date', '>=', $startDate->toDateString())
            ->whereDate('due_date', '<=', $endDate->toDateString())
            ->where('status', '!=', TaskOccurrenceStatus::Cancelled->value)
            ->with([
                'task.inventoryItem',
                'task.professionalContact',
                'task.rotation',
                'assignedMember.user',
            ])
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->orderBy('id');

        if (in_array($type, ['task', 'routine', 'maintenance'], true)) {
            $query->whereHas('task', fn ($tasks) => $tasks->where('kind', $type));
        } elseif ($type === 'appointment') {
            $query->whereHas('task', fn ($tasks) => $tasks->whereNotNull('appointment_at'));
        }
        if ($category !== null && $category !== '') {
            $query->whereHas('task', fn ($tasks) => $tasks->where('category', $category));
        }
        if ($memberId !== null && $memberId !== '') {
            $query->where('assigned_member_id', $memberId);
        }

        $items = [];
        $days = [];
        foreach ($query->get() as $occurrence) {
            $item = $this->mapOccurrence($occurrence);
            $items[] = $item;
            $days[$item['due_date']][] = $item;
        }

        return [
            'start' => $startDate->toDateString(),
            'end' => $endDate->toDateString(),
            'items' => $items,
            'days' => $days,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function month(Household|string $household, int $year, int $month, array $filters = [], ?User $actor = null): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();

        return $this->forRange($household, $start, $end, $filters, $actor);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function week(Household|string $household, CarbonInterface $anchor, array $filters = [], ?User $actor = null): array
    {
        $start = Carbon::instance($anchor)->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = $start->copy()->addDays(6);

        return $this->forRange($household, $start, $end, $filters, $actor);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function day(Household|string $household, CarbonInterface $day, array $filters = [], ?User $actor = null): array
    {
        $start = Carbon::instance($day)->startOfDay();

        return $this->forRange($household, $start, $start->copy(), $filters, $actor);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function agenda(Household|string $household, CarbonInterface $from, int $days = 30, array $filters = [], ?User $actor = null): array
    {
        $start = Carbon::instance($from)->startOfDay();
        $end = $start->copy()->addDays(max(1, $days) - 1);

        return $this->forRange($household, $start, $end, $filters, $actor);
    }

    /** @return array<string, mixed> */
    private function mapOccurrence(TaskOccurrence $occurrence): array
    {
        $task = $occurrence->task;

        return [
            'occurrence_id' => $occurrence->id,
            'id' => $occurrence->id,
            'task_id' => $occurrence->task_id,
            'title' => $task->title,
            'kind' => $task->kind->value,
            'category' => $task->category?->value,
            'priority' => $task->priority->value,
            'due_date' => $occurrence->due_date->toDateString(),
            'due_time' => $occurrence->due_time,
            'status' => $occurrence->status->value,
            'assigned_member_id' => $occurrence->assigned_member_id,
            'assigned_member_name' => $occurrence->assignedMember?->user?->name,
            'is_rotation' => $task->rotation !== null,
            'professional_contact_id' => $task->professional_contact_id,
            'professional_contact_name' => $task->professionalContact?->display_name,
            'appointment_at' => $task->appointment_at?->toDateTimeString(),
            'inventory_item_id' => $task->inventory_item_id,
            'inventory_item_name' => $task->inventoryItem?->name,
            'location_id' => $task->location_id,
        ];
    }
}
