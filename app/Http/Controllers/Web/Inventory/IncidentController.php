<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryIncident;
use App\Actions\Inventory\ResolveInventoryIncident;
use App\Actions\Inventory\UpdateInventoryIncident;
use App\Data\Inventory\CreateInventoryIncidentData;
use App\Data\Inventory\ResolveInventoryIncidentData;
use App\Data\Inventory\UpdateInventoryIncidentData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\CreateInventoryIncidentRequest;
use App\Http\Requests\Inventory\ResolveInventoryIncidentRequest;
use App\Http\Requests\Inventory\UpdateInventoryIncidentRequest;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;

/**
 * Handles incident modal mutations from the item detail page.
 */
final class IncidentController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        CreateInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        CreateInventoryIncident $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            CreateInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.incident_created'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function update(
        UpdateInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryIncident $incident,
        UpdateInventoryIncident $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($incident->inventory_item_id === $item->id, 404);
        $action->execute(
            $incident,
            UpdateInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.incident_updated'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function resolve(
        ResolveInventoryIncidentRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryIncident $incident,
        ResolveInventoryIncident $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($incident->inventory_item_id === $item->id, 404);
        $action->execute(
            $incident,
            ResolveInventoryIncidentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.incident_resolved'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }
}
