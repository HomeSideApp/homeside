<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\DeleteRestockRule;
use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteRestockRuleRequest;
use App\Http\Requests\Inventory\UpdateRestockRuleRequest;
use App\Http\Resources\Inventory\InventoryRestockRuleResource;
use App\Models\Household;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class RestockRuleController extends Controller
{
    use InteractsWithInventoryApi;

    public function update(
        UpdateRestockRuleRequest $request,
        Household $household,
        InventoryItem $item,
        UpdateRestockRule $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $rule = $action->execute(
            $item,
            InventoryRestockRuleData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $rule->load('defaultShoppingList');

        return (new InventoryRestockRuleResource($rule))->response()->setStatusCode(200);
    }

    public function destroy(
        DeleteRestockRuleRequest $request,
        Household $household,
        InventoryItem $item,
        DeleteRestockRule $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        $action->execute($item, $this->authenticatedUser($request));

        return response()->noContent();
    }
}
