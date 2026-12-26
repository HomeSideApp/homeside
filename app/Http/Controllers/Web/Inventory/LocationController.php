<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocationPhoto;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\MoveInventoryLocation;
use App\Actions\Inventory\UpdateInventoryLocation;
use App\Actions\Inventory\UploadInventoryLocationPhoto;
use App\Data\Inventory\InventoryLocationData;
use App\Data\Inventory\MoveInventoryLocationData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteInventoryLocationPhotoRequest;
use App\Http\Requests\Inventory\DeleteInventoryLocationRequest;
use App\Http\Requests\Inventory\MoveInventoryLocationRequest;
use App\Http\Requests\Inventory\StoreInventoryLocationRequest;
use App\Http\Requests\Inventory\UpdateInventoryLocationRequest;
use App\Http\Requests\Inventory\UploadInventoryLocationPhotoRequest;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
        UploadInventoryLocationPhoto $uploadPhoto,
        DeleteInventoryLocationPhoto $deletePhoto,
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $location = $action->execute(
            $household,
            InventoryLocationData::fromArray($request->validated()),
            $user,
        );
        $this->applyPhotoChanges($location, $request, $user, $uploadPhoto, $deletePhoto);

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
        UploadInventoryLocationPhoto $uploadPhoto,
        DeleteInventoryLocationPhoto $deletePhoto,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $user = $this->authenticatedUser($request);
        $updated = $action->execute(
            $location,
            InventoryLocationData::fromArray($request->validated()),
            $user,
        );
        $this->applyPhotoChanges($updated, $request, $user, $uploadPhoto, $deletePhoto);

        $this->flashToast(__('inventory.toasts.location_updated'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function storePhoto(
        UploadInventoryLocationPhotoRequest $request,
        Household $household,
        InventoryLocation $location,
        UploadInventoryLocationPhoto $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $file = $request->file('photo');
        abort_unless($file instanceof UploadedFile, 422);
        $action->execute($location, $file, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.location_photo_updated'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function destroyPhoto(
        DeleteInventoryLocationPhotoRequest $request,
        Household $household,
        InventoryLocation $location,
        DeleteInventoryLocationPhoto $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $location->household_id);
        $action->execute($location, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.location_photo_removed'));

        return to_route('households.inventory.locations.show', [$household, $location]);
    }

    public function showPhoto(Household $household, InventoryLocation $location): BinaryFileResponse
    {
        $this->assertHouseholdOwns($household, $location->household_id);
        $path = $location->photo_path;
        abort_unless(is_string($path) && $path !== '', 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), ['Content-Type' => 'image/webp']);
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

    private function applyPhotoChanges(
        InventoryLocation $location,
        StoreInventoryLocationRequest|UpdateInventoryLocationRequest $request,
        User $user,
        UploadInventoryLocationPhoto $uploadPhoto,
        DeleteInventoryLocationPhoto $deletePhoto,
    ): InventoryLocation {
        if ($request->boolean('remove_photo')) {
            $location = $deletePhoto->execute($location, $user);
        }

        $file = $request->file('photo');
        if ($file instanceof UploadedFile) {
            $location = $uploadPhoto->execute($location, $file, $user);
        }

        return $location;
    }
}
