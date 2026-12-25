<?php

namespace App\Actions\Inventory;

use App\Models\InventoryMaintenanceTask;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a maintenance task while preserving its historical logs.
 */
final class DeleteInventoryMaintenanceTask
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryMaintenanceTask $task, User $actor): void
    {
        $item = $task->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($task, $item, $household, $actor): void {
            $taskId = $task->id;
            $name = $task->name;
            $task->delete();

            $this->activity->execute($household, $item, 'maintenance_task.deleted', $actor, __('inventory.activity.maintenance_task_deleted', [
                'item' => $item->name,
                'task' => $name,
            ]), ['task_id' => $taskId]);
        });
    }
}
