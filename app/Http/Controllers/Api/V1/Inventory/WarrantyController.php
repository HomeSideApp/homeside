<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CreateInventoryWarranty;
use App\Actions\Inventory\DeleteInventoryWarranty;
use App\Actions\Inventory\UpdateInventoryWarranty;
use App\Data\Inventory\InventoryWarrantyData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CreateInventoryWarrantyRequest;
use App\Http\Requests\Inventory\DeleteInventoryWarrantyRequest;
use App\Http\Requests\Inventory\UpdateInventoryWarrantyRequest;
use App\Http\Resources\Inventory\InventoryWarrantyResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryWarranty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class WarrantyController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        CreateInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryWarranty $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $warranty = $action->execute(
            $item,
            InventoryWarrantyData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return InventoryWarrantyResource::make($warranty)->response()->setStatusCode(201);
    }

    public function update(
        UpdateInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryWarranty $warranty,
        UpdateInventoryWarranty $action,
    ): InventoryWarrantyResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($warranty->inventory_item_id === $item->id, 404);
        $updated = $action->execute(
            $warranty,
            InventoryWarrantyData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryWarrantyResource($updated);
    }

    public function destroy(
        DeleteInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryWarranty $warranty,
        DeleteInventoryWarranty $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($warranty->inventory_item_id === $item->id, 404);
        $action->execute($warranty, $this->authenticatedUser($request));

        return response()->noContent();
    }
}
