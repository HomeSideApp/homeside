<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\AssignItemsToLocation;
use App\Actions\Inventory\CreateInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocationPhoto;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\MoveInventoryLocation;
use App\Actions\Inventory\UpdateInventoryLocation;
use App\Actions\Inventory\UploadInventoryLocationPhoto;
use App\Data\Inventory\AssignItemsToLocationData;
use App\Data\Inventory\InventoryLocationData;
use App\Data\Inventory\MoveInventoryLocationData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AssignItemsToLocationRequest;
use App\Http\Requests\Inventory\DeleteInventoryLocationPhotoRequest;
use App\Http\Requests\Inventory\DeleteInventoryLocationRequest;
use App\Http\Requests\Inventory\MoveInventoryLocationRequest;
use App\Http\Requests\Inventory\StoreInventoryLocationRequest;
use App\Http\Requests\Inventory\UpdateInventoryLocationRequest;
use App\Http\Requests\Inventory\UploadInventoryLocationPhotoRequest;
use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Http\Resources\Inventory\InventoryLocationResource;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LocationController extends Controller
{
    use InteractsWithInventoryApi;

    public function index(Request $request, Household $household, ListInventoryLocations $action): AnonymousResourceCollection
    {
        $locations = $action->execute($household, $this->authenticatedUser($request));

        return InventoryLocationResource::collection($locations);
    }

    public function store(
        StoreInventoryLocationRequest $request,
        Household $household,
        CreateInventoryLocation $action,
        UploadInventoryLocationPhoto $uploadPhoto,
        DeleteInventoryLocationPhoto $deletePhoto,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);
        $location = $action->execute(
            $household,
            InventoryLocationData::fromArray($request->validated()),
            $user,
        );
        $location = $this->applyPhotoChanges($location, $request, $user, $uploadPhoto, $deletePhoto);

        return InventoryLocationResource::make($location)->response()->setStatusCode(201);
    }

    public function show(
        Request $request,
        Household $household,
        InventoryLocation $location,
        ListInventoryLocations $action,
    ): InventoryLocationResource {
        $this->assertHouseholdMatches($household, $location->household_id);
        $tree = $action->execute($household, $this->authenticatedUser($request));
        $node = $this->findNode($tree, $location->id);
        abort_unless($node instanceof InventoryLocation, 404);

        return new InventoryLocationResource($node);
    }

    public function update(
        UpdateInventoryLocationRequest $request,
        Household $household,
        InventoryLocation $location,
        UpdateInventoryLocation $action,
        UploadInventoryLocationPhoto $uploadPhoto,
        DeleteInventoryLocationPhoto $deletePhoto,
    ): InventoryLocationResource {
        $this->assertHouseholdMatches($household, $location->household_id);
        $user = $this->authenticatedUser($request);
        $updated = $action->execute(
            $location,
            InventoryLocationData::fromArray($request->validated()),
            $user,
        );
        $updated = $this->applyPhotoChanges($updated, $request, $user, $uploadPhoto, $deletePhoto);

        return new InventoryLocationResource($updated);
    }

    public function storePhoto(
        UploadInventoryLocationPhotoRequest $request,
        Household $household,
        InventoryLocation $location,
        UploadInventoryLocationPhoto $action,
    ): InventoryLocationResource {
        $this->assertHouseholdMatches($household, $location->household_id);
        $file = $request->file('photo');
        abort_unless($file instanceof UploadedFile, 422);
        $updated = $action->execute($location, $file, $this->authenticatedUser($request));

        return new InventoryLocationResource($updated);
    }

    public function destroyPhoto(
        DeleteInventoryLocationPhotoRequest $request,
        Household $household,
        InventoryLocation $location,
        DeleteInventoryLocationPhoto $action,
    ): InventoryLocationResource {
        $this->assertHouseholdMatches($household, $location->household_id);
        $updated = $action->execute($location, $this->authenticatedUser($request));

        return new InventoryLocationResource($updated);
    }

    public function showPhoto(Household $household, InventoryLocation $location): BinaryFileResponse
    {
        $this->assertHouseholdMatches($household, $location->household_id);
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
    ): Response {
        $this->assertHouseholdMatches($household, $location->household_id);
        $action->execute($location, $this->authenticatedUser($request));

        return response()->noContent();
    }

    public function move(
        MoveInventoryLocationRequest $request,
        Household $household,
        InventoryLocation $location,
        MoveInventoryLocation $action,
    ): InventoryLocationResource {
        $this->assertHouseholdMatches($household, $location->household_id);
        $moved = $action->execute(
            $location,
            MoveInventoryLocationData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryLocationResource($moved);
    }

    public function assign(
        AssignItemsToLocationRequest $request,
        Household $household,
        AssignItemsToLocation $action,
    ): AnonymousResourceCollection {
        $validated = $request->validated();
        $location = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->find($validated['location_id']);
        abort_unless($location instanceof InventoryLocation, 404);
        $items = $action->execute(
            $location,
            AssignItemsToLocationData::fromArray($validated),
            $this->authenticatedUser($request),
        );

        return InventoryItemDetailResource::collection($items);
    }

    public function qr(Request $request, Household $household, InventoryLocation $location, QrCodeGenerator $qr): JsonResponse
    {
        $this->assertHouseholdMatches($household, $location->household_id);

        return response()->json([
            'data' => $this->qrPayload(
                $request,
                'location',
                $location->qr_code,
                $qr->locationPayload($location->qr_code),
                route('api.v1.households.inventory.locations.qr', [
                    'household' => $household,
                    'location' => $location,
                ]),
            ),
        ]);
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

    /**
     * @param  Collection<int, InventoryLocation>  $nodes
     */
    private function findNode(Collection $nodes, string $id): ?InventoryLocation
    {
        foreach ($nodes as $node) {
            if ($node->id === $id) {
                return $node;
            }
            $children = $node->relationLoaded('children') ? $node->getRelation('children') : collect();
            if ($children instanceof Collection) {
                $found = $this->findNode($children, $id);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }
}
