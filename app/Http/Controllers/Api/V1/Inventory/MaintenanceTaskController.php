<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CompleteInventoryMaintenanceTask;
use App\Actions\Inventory\CreateInventoryMaintenanceTask;
use App\Actions\Inventory\DeleteInventoryMaintenanceLog;
use App\Actions\Inventory\DeleteInventoryMaintenanceTask;
use App\Actions\Inventory\UpdateInventoryMaintenanceTask;
use App\Data\Inventory\CompleteInventoryMaintenanceData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryMaintenanceTaskData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CompleteInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\CreateInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\DeleteInventoryMaintenanceLogRequest;
use App\Http\Requests\Inventory\DeleteInventoryMaintenanceTaskRequest;
use App\Http\Requests\Inventory\UpdateInventoryMaintenanceTaskRequest;
use App\Http\Resources\Inventory\InventoryMaintenanceLogResource;
use App\Http\Resources\Inventory\InventoryMaintenanceTaskResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class MaintenanceTaskController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        CreateInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryMaintenanceTask $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $task = $action->execute(
            $item,
            InventoryMaintenanceTaskData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $task->load('responsibleMember.user');

        return InventoryMaintenanceTaskResource::make($task)->response()->setStatusCode(201);
    }

    public function update(
        UpdateInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        UpdateInventoryMaintenanceTask $action,
    ): InventoryMaintenanceTaskResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $updated = $action->execute(
            $task,
            InventoryMaintenanceTaskData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $updated->load('responsibleMember.user');

        return new InventoryMaintenanceTaskResource($updated);
    }

    public function destroy(
        DeleteInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        DeleteInventoryMaintenanceTask $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $action->execute($task, $this->authenticatedUser($request));

        return response()->noContent();
    }

    public function complete(
        CompleteInventoryMaintenanceTaskRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceTask $task,
        CompleteInventoryMaintenanceTask $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($task->inventory_item_id === $item->id, 404);
        $validated = $request->validated();
        $log = $action->execute(
            $task,
            CompleteInventoryMaintenanceData::fromArray($validated),
            $this->authenticatedUser($request),
            InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $validated['economic_transaction_id'] ?? null,
                'new_expense' => $validated['new_expense'] ?? null,
            ]),
        );
        $log->load('completedByUser');

        return InventoryMaintenanceLogResource::make($log)->response()->setStatusCode(201);
    }

    public function destroyLog(
        DeleteInventoryMaintenanceLogRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryMaintenanceLog $log,
        DeleteInventoryMaintenanceLog $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($log->inventory_item_id === $item->id, 404);
        $action->execute($log, $this->authenticatedUser($request));

        return response()->noContent();
    }
}
