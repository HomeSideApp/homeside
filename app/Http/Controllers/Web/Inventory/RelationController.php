<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryRelation;
use App\Actions\Inventory\DeleteInventoryRelation;
use App\Data\Inventory\CreateInventoryRelationData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\CreateInventoryRelationRequest;
use App\Http\Requests\Inventory\DeleteInventoryRelationRequest;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemRelation;
use Illuminate\Http\RedirectResponse;

/**
 * Handles component and consumable relation mutations from the item detail page.
 */
final class RelationController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        CreateInventoryRelationRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryRelation $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            CreateInventoryRelationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.relation_created'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteInventoryRelationRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemRelation $relation,
        DeleteInventoryRelation $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($relation->inventory_item_id === $item->id, 404);
        $action->execute($relation, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.relation_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }
}
