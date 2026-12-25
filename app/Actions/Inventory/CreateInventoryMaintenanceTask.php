<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryMaintenanceTaskData;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\HouseholdMember;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceTask;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryMaintenanceScheduler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a maintenance task for an inventory item and schedules its next due date.
 */
final class CreateInventoryMaintenanceTask
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryMaintenanceScheduler $scheduler,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, InventoryMaintenanceTaskData $data, User $actor): InventoryMaintenanceTask
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);
        $this->assertData($household->id, $data);

        $intervalValue = $data->frequency === InventoryMaintenanceFrequency::Custom ? $data->intervalValue : null;
        $intervalUnit = $data->frequency === InventoryMaintenanceFrequency::Custom ? $data->intervalUnit : null;
        $nextDueAt = $data->nextDueProvided
            ? $data->nextDueAt
            : $this->scheduler->nextDue(Carbon::now(), $data->frequency, $intervalValue, $intervalUnit);

        return DB::transaction(function () use ($item, $data, $household, $actor, $intervalValue, $intervalUnit, $nextDueAt): InventoryMaintenanceTask {
            $task = InventoryMaintenanceTask::query()->create([
                'inventory_item_id' => $item->id,
                'name' => $data->name,
                'frequency' => $data->frequency,
                'interval_value' => $intervalValue,
                'interval_unit' => $intervalUnit,
                'next_due_at' => $nextDueAt,
                'responsible_member_id' => $data->responsibleMemberId,
                'reminder_days_before' => max(0, $data->reminderDaysBefore),
                'notes' => $data->notes,
                'is_active' => $data->isActive,
            ]);

            $this->activity->execute($household, $item, 'maintenance_task.created', $actor, __('inventory.activity.maintenance_task_created', [
                'item' => $item->name,
                'task' => $task->name,
            ]), ['task_id' => $task->id]);

            return $task->refresh()->load('responsibleMember');
        });
    }

    private function assertData(string $householdId, InventoryMaintenanceTaskData $data): void
    {
        if ($data->frequency === InventoryMaintenanceFrequency::Custom
            && (($data->intervalValue ?? 0) < 1 || $data->intervalUnit === null)) {
            throw ValidationException::withMessages([
                'interval_value' => __('inventory.validation.maintenance_interval_required'),
            ]);
        }
        if ($data->responsibleMemberId !== null
            && ! HouseholdMember::query()->where('household_id', $householdId)->whereKey($data->responsibleMemberId)->exists()) {
            throw ValidationException::withMessages([
                'responsible_member_id' => __('inventory.validation.maintenance_responsible_invalid'),
            ]);
        }
    }
}
