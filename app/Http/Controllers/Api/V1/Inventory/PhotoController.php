<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\DeleteInventoryItemPhoto;
use App\Actions\Inventory\SetPrimaryInventoryItemPhoto;
use App\Actions\Inventory\UploadInventoryItemPhoto;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteInventoryItemPhotoRequest;
use App\Http\Requests\Inventory\SetPrimaryInventoryItemPhotoRequest;
use App\Http\Requests\Inventory\UploadInventoryItemPhotoRequest;
use App\Http\Resources\Inventory\InventoryItemPhotoResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PhotoController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        UploadInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        UploadInventoryItemPhoto $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $validated = $request->validated();
        $photo = $action->execute(
            $item,
            $request->file('photo'),
            $this->authenticatedUser($request),
            filter_var($validated['is_primary'] ?? false, FILTER_VALIDATE_BOOL),
            isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
        );
        $photo->load(['item', 'uploader']);

        return InventoryItemPhotoResource::make($photo)->response()->setStatusCode(201);
    }

    public function destroy(
        DeleteInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemPhoto $photo,
        DeleteInventoryItemPhoto $action,
    ): Response {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($photo->inventory_item_id === $item->id, 404);
        $action->execute($photo, $this->authenticatedUser($request));

        return response()->noContent();
    }

    public function primary(
        SetPrimaryInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemPhoto $photo,
        SetPrimaryInventoryItemPhoto $action,
    ): InventoryItemPhotoResource {
        $this->assertHouseholdMatches($household, $item->household_id);
        abort_unless($photo->inventory_item_id === $item->id, 404);
        $updated = $action->execute($photo, $this->authenticatedUser($request));
        $updated->setRelation('item', $item);

        return new InventoryItemPhotoResource($updated);
    }

    public function file(Household $household, InventoryItemPhoto $photo): BinaryFileResponse
    {
        abort_unless($photo->item->household_id === $household->id, 404);
        $disk = Storage::disk($photo->disk);
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), ['Content-Type' => 'image/webp']);
    }
}
