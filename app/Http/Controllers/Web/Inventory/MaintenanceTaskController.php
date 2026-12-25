<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CompleteInventoryMaintenanceTask;
use App\Actions\Inventory\CreateInventoryMaintenanceTask;
use App\Actions\Inventory\DeleteInventoryMaintenanceLog;
use App\Actions\Inventory\DeleteInventoryMaintenanceTask;
use App\Actions\Inventory\UpdateInventoryMaintenanceTask;
use App\Data\Inventory\CompleteInventoryMaintenanceData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryMaintenanceTaskData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\CompleteInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\CreateInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\DeleteInventoryMaintenanceLogRequest;
use App\Http\Requests\Inventory\DeleteInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\UpdateInventoryMaintenanceTaskRequest;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use Illuminate\Http\RedirectResponse;

/**
 * Handles maintenance task and log modal mutations from the item detail page.
 */
final class MaintenanceTaskController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        CreateInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryMaintenanceTask $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            InventoryMaintenanceTaskData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.maintenance_task_created'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function update(
        UpdateInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        UpdateInventoryMaintenanceTask $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $action->execute(
            $task,
            InventoryMaintenanceTaskData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.maintenance_task_updated'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        DeleteInventoryMaintenanceTask $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $action->execute($task, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.maintenance_task_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function complete(
        CompleteInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        CompleteInventoryMaintenanceTask $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $validated = $request->validated();
        $action->execute(
            $task,
            CompleteInventoryMaintenanceData::fromArray($validated),
            $this->authenticatedUser($request),
            InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $validated['economic_transaction_id'] ?? null,
                'new_expense' => $validated['new_expense'] ?? null,
            ]),
        );

        $this->flashToast(__('inventory.toasts.maintenance_completed'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroyLog(
        DeleteInventoryMaintenanceLogRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceLog $log,
        DeleteInventoryMaintenanceLog $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($log->inventory_item_id === $item->id, 404);
        $action->execute($log, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.maintenance_log_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }
}
