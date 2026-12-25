<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryMaintenanceTaskData;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\HouseholdMember;
use App\Models\InventoryMaintenanceTask;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryMaintenanceScheduler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates a maintenance task, recalculating its schedule when the recurrence changes.
 */
final class UpdateInventoryMaintenanceTask
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryMaintenanceScheduler $scheduler,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryMaintenanceTask $task, InventoryMaintenanceTaskData $data, User $actor): InventoryMaintenanceTask
    {
        $item = $task->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($data->frequency === InventoryMaintenanceFrequency::Custom
            && (($data->intervalValue ?? 0) < 1 || $data->intervalUnit === null)) {
            throw ValidationException::withMessages([
                'interval_value' => __('inventory.validation.maintenance_interval_required'),
            ]);
        }
        if ($data->responsibleMemberId !== null
            && ! HouseholdMember::query()->where('household_id', $household->id)->whereKey($data->responsibleMemberId)->exists()) {
            throw ValidationException::withMessages([
                'responsible_member_id' => __('inventory.validation.maintenance_responsible_invalid'),
            ]);
        }

        $intervalValue = $data->frequency === InventoryMaintenanceFrequency::Custom ? $data->intervalValue : null;
        $intervalUnit = $data->frequency === InventoryMaintenanceFrequency::Custom ? $data->intervalUnit : null;
        $frequencyChanged = $task->frequency !== $data->frequency
            || $task->interval_value !== $intervalValue
            || $task->interval_unit !== $intervalUnit;

        if ($data->nextDueProvided) {
            $nextDueAt = $data->nextDueAt;
        } elseif ($frequencyChanged) {
            $nextDueAt = $this->scheduler->nextDue(
                $task->last_completed_at ?? Carbon::now(),
                $data->frequency,
                $intervalValue,
                $intervalUnit,
            );
        } else {
            $nextDueAt = $task->next_due_at;
        }

        return DB::transaction(function () use ($task, $item, $data, $household, $actor, $intervalValue, $intervalUnit, $nextDueAt): InventoryMaintenanceTask {
            $task->update([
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

            $this->activity->execute($household, $item, 'maintenance_task.updated', $actor, __('inventory.activity.maintenance_task_updated', [
                'item' => $item->name,
                'task' => $task->name,
            ]), ['task_id' => $task->id]);

            return $task->refresh()->load('responsibleMember');
        });
    }
}
