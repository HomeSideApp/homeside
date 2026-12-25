<?php

namespace App\Actions\Inventory;

use App\Models\InventoryMaintenanceLog;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a historical maintenance log entry.
 */
final class DeleteInventoryMaintenanceLog
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryMaintenanceLog $log, User $actor): void
    {
        $item = $log->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($log, $item, $household, $actor): void {
            $logId = $log->id;
            $log->delete();

            $this->activity->execute($household, $item, 'maintenance_log.deleted', $actor, __('inventory.activity.maintenance_log_deleted', [
                'item' => $item->name,
            ]), ['log_id' => $logId]);
        });
    }
}
