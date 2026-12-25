<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocation;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\MoveInventoryLocation;
use App\Actions\Inventory\UpdateInventoryLocation;
use App\Data\Inventory\InventoryLocationData;
use App\Data\Inventory\MoveInventoryLocationData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteInventoryLocationRequest;
use App\Http\Requests\Inventory\MoveInventoryLocationRequest;
use App\Http\Requests\Inventory\StoreInventoryLocationRequest;
use App\Http\Requests\Inventory\UpdateInventoryLocationRequest;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the storage location tree pages and modal mutations.
 */
final class LocationController extends Controller
{
    use InteractsWithInventoryWeb;

    public function index(Household $household): RedirectResponse
    {
        return to_route('households.inventory.storage.index', $household);
    }

    public function create(Household $household): RedirectResponse
    {
        return to_route('households.inventory.storage.index', $household);
    }

    public function store(
        StoreInventoryLocationRequest $request,
        Household $household,
        CreateInventoryLocation $action,
    ): RedirectResponse {
        $location = $action->execute(
            $household,
            InventoryLocationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.location_created'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function show(
        Request $request,
        Household $household,
        InventoryLocation $location,
        ListInventoryLocations $locations,
    ): Response {
        $this->assertHouseholdOwns($household, $location->household_id);
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $tree = $locations->execute($household, $user);
        $node = $props->findLocationNode($tree, $location->id);
        abort_unless($node instanceof InventoryLocation, 404);

        $qr = app(QrCodeGenerator::class);

        return Inertia::render('inventory/Locations/Show', [
            'household' => $props->household($household),
            'location' => $props->locationDetail($node, $request),
            'locations' => $props->flatLocations($tree, $request),
            'categories' => $props->categories($household, $request),
            'items_for_assign' => $props->pickerItems($household, $request, null, true),
            'can' => $props->can($user, $household),
            'qr' => [
                'code' => $node->qr_code,
                'payload' => $qr->locationPayload($node->qr_code),
                'url' => route('households.inventory.locations.qr', ['household' => $household, 'location' => $node]),
            ],
        ]);
    }

    public function edit(Household $household, InventoryLocation $location): RedirectResponse
    {
        $this->assertHouseholdOwns($household, $location->household_id);

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function update(
        UpdateInventoryLocationRequest $request,
        Household $household,
        InventoryLocation $location,
        UpdateInventoryLocation $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $action->execute(
            $location,
            InventoryLocationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.location_updated'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function destroy(
        DeleteInventoryLocationRequest $request,
        Household $household,
        InventoryLocation $location,
        DeleteInventoryLocation $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $action->execute($location, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.location_deleted'));

        return to_route('households.inventory.storage.index', $household);
    }

    public function move(
        MoveInventoryLocationRequest $request,
        Household $household,
        InventoryLocation $location,
        MoveInventoryLocation $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $action->execute(
            $location,
            MoveInventoryLocationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.location_moved'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }
}
