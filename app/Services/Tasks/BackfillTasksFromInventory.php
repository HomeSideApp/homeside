<?php

namespace App\Services\Tasks;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskState;
use App\Models\HouseholdMember;
use App\Models\Incident;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Illuminate\Support\Facades\DB;

/**
 * Backfills the legacy inventory maintenance tasks, logs and incidents into
 * the household tasks domain while leaving the legacy tables untouched.
 *
 * The operation is idempotent: every migrated row carries a legacy source
 * marker and rows that already exist are skipped on subsequent runs.
 */
final class BackfillTasksFromInventory
{
    /** @var array<string, int> */
    private array $nextIncidentNumbers = [];

    /** @var array<string, string|null> */
    private array $memberIdsByUser = [];

    /** @var array<string, string|null> */
    private array $itemLocationIds = [];

    public function execute(): void
    {
        DB::transaction(function (): void {
            $this->nextIncidentNumbers = [];
            $this->memberIdsByUser = [];
            $this->itemLocationIds = [];

            $this->backfillMaintenanceTasks();
            $this->backfillMaintenanceLogs();
            $this->backfillIncidents();
        });
    }

    private function backfillMaintenanceTasks(): void
    {
        InventoryMaintenanceTask::query()
            ->with('item')
            ->orderBy('created_at')
            ->orderBy('id')
            ->each(function (InventoryMaintenanceTask $legacy): void {
                if ($this->taskExists('inventory_maintenance_task', $legacy->id)) {
                    return;
                }

                $item = $legacy->item;
                $recurrence = $this->mapRecurrence(
                    $legacy->frequency,
                    $legacy->interval_value,
                    $legacy->interval_unit,
                );

                $dueDate = $legacy->next_due_at?->toDateString();

                Task::query()->create([
                    'household_id' => $item->household_id,
                    'kind' => TaskKind::Maintenance,
                    'title' => $legacy->name,
                    'description' => $legacy->notes,
                    'category' => TaskCategory::Maintenance,
                    'priority' => TaskPriority::Normal,
                    'state' => $legacy->is_active ? TaskState::Pending : TaskState::Archived,
                    'due_date' => $dueDate,
                    'due_time' => $legacy->next_due_at?->format('H:i:s'),
                    'assigned_member_id' => $legacy->responsible_member_id,
                    'execution_mode' => TaskExecutionMode::Sequential,
                    'recurrence_mode' => $recurrence['mode'],
                    'recurrence_frequency' => $recurrence['frequency'],
                    'recurrence_interval' => $recurrence['interval'],
                    'recurrence_starts_at' => $dueDate ?? $legacy->created_at?->toDateString(),
                    'recurrence_next_at' => $legacy->next_due_at,
                    'inventory_item_id' => $legacy->inventory_item_id,
                    'location_id' => $this->itemLocationId($item->id),
                    'maintenance_type' => TaskMaintenanceType::Preventive,
                    'measurement_mandatory' => false,
                    'archived_at' => $legacy->is_active ? null : ($legacy->created_at ?? now()),
                    'completed_at' => $legacy->last_completed_at,
                    'created_by_member_id' => $item->owner_member_id,
                    'legacy_source_type' => 'inventory_maintenance_task',
                    'legacy_source_id' => $legacy->id,
                ]);
            });
    }

    private function backfillMaintenanceLogs(): void
    {
        InventoryMaintenanceLog::query()
            ->with('item')
            ->orderBy('completed_at')
            ->orderBy('id')
            ->each(function (InventoryMaintenanceLog $legacy): void {
                if ($this->occurrenceExists($legacy->id)) {
                    return;
                }

                $item = $legacy->item;
                $task = $this->resolveTaskForLog($legacy, $item);
                $completedByMemberId = $this->memberIdForUser($item->household_id, $legacy->completed_by);
                $date = $legacy->completed_at->toDateString();
                $time = $legacy->completed_at->format('H:i:s');

                TaskOccurrence::query()->create([
                    'household_id' => $item->household_id,
                    'task_id' => $task->id,
                    'due_date' => $date,
                    'due_time' => $time,
                    'original_due_date' => $date,
                    'original_due_time' => $time,
                    'status' => TaskOccurrenceStatus::Completed,
                    'assigned_member_id' => $task->assigned_member_id,
                    'completed_at' => $legacy->completed_at,
                    'completed_by_member_id' => $completedByMemberId,
                    'notes' => $legacy->notes,
                    'real_cost_minor' => $legacy->cost_minor,
                    'currency' => $legacy->currency,
                    'economic_transaction_id' => $legacy->economic_transaction_id,
                    'legacy_source_type' => 'inventory_maintenance_log',
                    'legacy_source_id' => $legacy->id,
                ]);
            });
    }

    private function resolveTaskForLog(InventoryMaintenanceLog $legacy, InventoryItem $item): Task
    {
        if ($legacy->maintenance_task_id !== null) {
            $task = Task::query()
                ->where('legacy_source_type', 'inventory_maintenance_task')
                ->where('legacy_source_id', $legacy->maintenance_task_id)
                ->first();

            if ($task !== null) {
                return $task;
            }
        }

        $existing = Task::query()
            ->where('legacy_source_type', 'inventory_maintenance_log')
            ->where('legacy_source_id', $legacy->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return Task::query()->create([
            'household_id' => $item->household_id,
            'kind' => TaskKind::Maintenance,
            'title' => 'Mantenimiento - '.$item->name,
            'description' => $legacy->notes,
            'category' => TaskCategory::Maintenance,
            'priority' => TaskPriority::Normal,
            'state' => TaskState::Completed,
            'due_date' => $legacy->completed_at->toDateString(),
            'due_time' => $legacy->completed_at->format('H:i:s'),
            'execution_mode' => TaskExecutionMode::Sequential,
            'inventory_item_id' => $item->id,
            'location_id' => $this->itemLocationId($item->id),
            'maintenance_type' => TaskMaintenanceType::Preventive,
            'measurement_mandatory' => false,
            'completed_at' => $legacy->completed_at,
            'created_by_member_id' => $this->memberIdForUser($item->household_id, $legacy->completed_by),
            'legacy_source_type' => 'inventory_maintenance_log',
            'legacy_source_id' => $legacy->id,
        ]);
    }

    private function backfillIncidents(): void
    {
        InventoryIncident::query()
            ->with('item')
            ->orderBy('occurred_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->each(function (InventoryIncident $legacy): void {
                if ($this->incidentExists($legacy->id)) {
                    return;
                }

                $item = $legacy->item;
                [$severity, $operationalStatus] = $this->mapIncidentImpact($legacy->impact);

                Incident::query()->create([
                    'household_id' => $item->household_id,
                    'number' => $this->nextIncidentNumber($item->household_id),
                    'title' => $legacy->title,
                    'description' => $legacy->description,
                    'detected_on' => $legacy->occurred_at->toDateString(),
                    'severity' => $severity,
                    'operational_status' => $operationalStatus,
                    'status' => $legacy->status === InventoryIncidentStatus::Resolved
                        ? IncidentStatus::Resolved
                        : IncidentStatus::Open,
                    'resolved_at' => $legacy->resolved_at,
                    'resolution_notes' => $legacy->resolution_notes,
                    'cost_minor' => $legacy->cost_minor,
                    'currency' => $legacy->currency,
                    'economic_transaction_id' => $legacy->economic_transaction_id,
                    'inventory_item_id' => $legacy->inventory_item_id,
                    'location_id' => $this->itemLocationId($item->id),
                    'created_by_member_id' => $this->memberIdForUser($item->household_id, $legacy->reported_by),
                    'legacy_source_type' => 'inventory_incident',
                    'legacy_source_id' => $legacy->id,
                ]);
            });
    }

    /**
     * @return array{mode: TaskRecurrenceMode|null, frequency: RecurrenceFrequency|null, interval: int|null}
     */
    private function mapRecurrence(
        InventoryMaintenanceFrequency $frequency,
        ?int $intervalValue,
        ?InventoryIntervalUnit $intervalUnit,
    ): array {
        return match ($frequency) {
            InventoryMaintenanceFrequency::Monthly => [
                'mode' => TaskRecurrenceMode::FixedCalendar,
                'frequency' => RecurrenceFrequency::Monthly,
                'interval' => 1,
            ],
            InventoryMaintenanceFrequency::Quarterly => [
                'mode' => TaskRecurrenceMode::FixedCalendar,
                'frequency' => RecurrenceFrequency::Monthly,
                'interval' => 3,
            ],
            InventoryMaintenanceFrequency::Semiannual => [
                'mode' => TaskRecurrenceMode::FixedCalendar,
                'frequency' => RecurrenceFrequency::Monthly,
                'interval' => 6,
            ],
            InventoryMaintenanceFrequency::Annual => [
                'mode' => TaskRecurrenceMode::FixedCalendar,
                'frequency' => RecurrenceFrequency::Yearly,
                'interval' => 1,
            ],
            InventoryMaintenanceFrequency::OneTime => [
                'mode' => null,
                'frequency' => null,
                'interval' => null,
            ],
            InventoryMaintenanceFrequency::Custom => [
                'mode' => TaskRecurrenceMode::FixedCalendar,
                'frequency' => match ($intervalUnit) {
                    InventoryIntervalUnit::Day => RecurrenceFrequency::Daily,
                    InventoryIntervalUnit::Week => RecurrenceFrequency::Weekly,
                    InventoryIntervalUnit::Month => RecurrenceFrequency::Monthly,
                    InventoryIntervalUnit::Year => RecurrenceFrequency::Yearly,
                    default => RecurrenceFrequency::Monthly,
                },
                'interval' => max(1, $intervalValue ?? 1),
            ],
        };
    }

    /**
     * @return array{0: IncidentSeverity, 1: IncidentOperationalStatus}
     */
    private function mapIncidentImpact(InventoryIncidentImpact $impact): array
    {
        return match ($impact) {
            InventoryIncidentImpact::OutOfService => [
                IncidentSeverity::High,
                IncidentOperationalStatus::OutOfService,
            ],
            InventoryIncidentImpact::Limited => [
                IncidentSeverity::Medium,
                IncidentOperationalStatus::Partial,
            ],
            InventoryIncidentImpact::Preventive => [
                IncidentSeverity::Low,
                IncidentOperationalStatus::Working,
            ],
        };
    }

    private function taskExists(string $sourceType, string $sourceId): bool
    {
        return Task::query()
            ->where('legacy_source_type', $sourceType)
            ->where('legacy_source_id', $sourceId)
            ->exists();
    }

    private function occurrenceExists(string $logId): bool
    {
        return TaskOccurrence::query()
            ->where('legacy_source_type', 'inventory_maintenance_log')
            ->where('legacy_source_id', $logId)
            ->exists();
    }

    private function incidentExists(string $incidentId): bool
    {
        return Incident::query()
            ->where('legacy_source_type', 'inventory_incident')
            ->where('legacy_source_id', $incidentId)
            ->exists();
    }

    private function nextIncidentNumber(string $householdId): string
    {
        if (! array_key_exists($householdId, $this->nextIncidentNumbers)) {
            $highest = Incident::query()
                ->where('household_id', $householdId)
                ->pluck('number')
                ->map(fn (string $number): int => (int) filter_var($number, FILTER_SANITIZE_NUMBER_INT))
                ->max() ?? 0;

            $this->nextIncidentNumbers[$householdId] = $highest;
        }

        $this->nextIncidentNumbers[$householdId]++;

        return sprintf('INC-%03d', $this->nextIncidentNumbers[$householdId]);
    }

    private function memberIdForUser(string $householdId, ?string $userId): ?string
    {
        if ($userId === null) {
            return null;
        }

        $key = $householdId.':'.$userId;

        if (! array_key_exists($key, $this->memberIdsByUser)) {
            $this->memberIdsByUser[$key] = HouseholdMember::query()
                ->where('household_id', $householdId)
                ->where('user_id', $userId)
                ->value('id');
        }

        return $this->memberIdsByUser[$key];
    }

    private function itemLocationId(string $itemId): ?string
    {
        if (! array_key_exists($itemId, $this->itemLocationIds)) {
            $this->itemLocationIds[$itemId] = InventoryItemLocation::query()
                ->where('inventory_item_id', $itemId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->value('location_id');
        }

        return $this->itemLocationIds[$itemId];
    }
}
