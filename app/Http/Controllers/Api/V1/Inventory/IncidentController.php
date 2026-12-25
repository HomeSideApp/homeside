<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CreateInventoryIncident;
use App\Actions\Inventory\ResolveInventoryIncident;
use App\Actions\Inventory\UpdateInventoryIncident;
use App\Data\Inventory\CreateInventoryIncidentData;
use App\Data\Inventory\ResolveInventoryIncidentData;
use App\Data\Inventory\UpdateInventoryIncidentData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CreateInventoryIncidentRequest;
use App\Http\Requests\Inventory\ResolveInventoryIncidentRequest;
use App\Http\Requests\Inventory\UpdateInventoryIncidentRequest;
use App\Http\Resources\Inventory\InventoryIncidentResource;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;

final class IncidentController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        CreateInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryIncident $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $incident = $action->execute(
            $item,
            CreateInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $incident->load(['reporter', 'economicTransaction']);

        return InventoryIncidentResource::make($incident)->response()->setStatusCode(201);
    }

    public function update(
        UpdateInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryIncident $incident,
        UpdateInventoryIncident $action,
    ): InventoryIncidentResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($incident->inventory_item_id === $item->id, 404);
        $updated = $action->execute(
            $incident,
            UpdateInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $updated->load(['reporter', 'economicTransaction']);

        return new InventoryIncidentResource($updated);
    }

    public function resolve(
        ResolveInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryIncident $incident,
        ResolveInventoryIncident $action,
    ): InventoryIncidentResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($incident->inventory_item_id === $item->id, 404);
        $resolved = $action->execute(
            $incident,
            ResolveInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $resolved->load(['reporter', 'economicTransaction']);

        return new InventoryIncidentResource($resolved);
    }
}
