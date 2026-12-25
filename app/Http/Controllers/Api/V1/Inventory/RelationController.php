<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CreateInventoryRelation;
use App\Actions\Inventory\DeleteInventoryRelation;
use App\Data\Inventory\CreateInventoryRelationData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CreateInventoryRelationRequest;
use App\Http\Requests\Inventory\DeleteInventoryRelationRequest;
use App\Http\Resources\Inventory\InventoryItemRelationResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemRelation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class RelationController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        CreateInventoryRelationRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryRelation $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $relation = $action->execute(
            $item,
            CreateInventoryRelationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return InventoryItemRelationResource::make($relation)->response()->setStatusCode(201);
    }

    public function destroy(
        DeleteInventoryRelationRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemRelation $relation,
        DeleteInventoryRelation $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($relation->inventory_item_id === $item->id, 404);
        $action->execute($relation, $this->authenticatedUser($request));

        return response()->noContent();
    }
}
