<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryWarranty;
use App\Actions\Inventory\DeleteInventoryWarranty;
use App\Actions\Inventory\UpdateInventoryWarranty;
use App\Data\Inventory\InventoryWarrantyData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\CreateInventoryWarrantyRequest;
use App\Http\Requests\Inventory\DeleteInventoryWarrantyRequest;
use App\Http\Requests\Inventory\UpdateInventoryWarrantyRequest;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryWarranty;
use Illuminate\Http\RedirectResponse;

/**
 * Handles warranty modal mutations from the item detail page.
 */
final class WarrantyController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        CreateInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryWarranty $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            InventoryWarrantyData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.warranty_created'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function update(
        UpdateInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryWarranty $warranty,
        UpdateInventoryWarranty $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($warranty->inventory_item_id === $item->id, 404);
        $action->execute(
            $warranty,
            InventoryWarrantyData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.warranty_updated'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteInventoryWarrantyRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryWarranty $warranty,
        DeleteInventoryWarranty $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($warranty->inventory_item_id === $item->id, 404);
        $action->execute($warranty, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.warranty_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }
}
