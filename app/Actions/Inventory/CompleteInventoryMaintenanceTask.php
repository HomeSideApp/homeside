<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\CompleteInventoryMaintenanceData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryMaintenanceScheduler;
use Illuminate\Support\Facades\DB;

/**
 * Records a completed maintenance event, links its cost and advances the task schedule.
 */
final class CompleteInventoryMaintenanceTask
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryMaintenanceScheduler $scheduler,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(
        InventoryMaintenanceTask $task,
        CompleteInventoryMaintenanceData $data,
        User $actor,
        ?InventoryEconomyLinkData $economyLink = null,
    ): InventoryMaintenanceLog {
        $item = $task->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        $costMinor = $data->costMinor;
        $currency = $data->currency;
        if ($costMinor === null && $economyLink?->newExpense !== null) {
            $costMinor = $economyLink->newExpense->amountMinor;
            $currency ??= $economyLink->newExpense->currency;
        }

        return DB::transaction(function () use ($task, $item, $data, $actor, $household, $economyLink, $costMinor, $currency): InventoryMaintenanceLog {
            $transactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $economyLink,
                $costMinor,
                $currency,
                $task->name.' — '.__('inventory.activity.maintenance_completed_title'),
                $data->completedAt,
            );

            $log = InventoryMaintenanceLog::query()->create([
                'inventory_item_id' => $item->id,
                'maintenance_task_id' => $task->id,
                'completed_at' => $data->completedAt,
                'completed_by' => $actor->id,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'notes' => $data->notes,
                'economic_transaction_id' => $transactionId,
            ]);

            if ($task->frequency === InventoryMaintenanceFrequency::OneTime) {
                $task->update([
                    'last_completed_at' => $data->completedAt,
                    'is_active' => false,
                    'next_due_at' => null,
                ]);
            } else {
                $task->update([
                    'last_completed_at' => $data->completedAt,
                    'next_due_at' => $this->scheduler->nextDue(
                        $data->completedAt,
                        $task->frequency,
                        $task->interval_value,
                        $task->interval_unit,
                    ),
                ]);
            }

            $this->activity->execute($household, $item, 'maintenance.completed', $actor, __('inventory.activity.maintenance_completed', [
                'item' => $item->name,
                'task' => $task->name,
            ]), [
                'task_id' => $task->id,
                'log_id' => $log->id,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId,
            ]);

            return $log->refresh()->load(['task', 'economicTransaction']);
        });
    }
}
