<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\DeleteInventoryItemPhoto;
use App\Actions\Inventory\SetPrimaryInventoryItemPhoto;
use App\Actions\Inventory\UploadInventoryItemPhoto;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteInventoryItemPhotoRequest;
use App\Http\Requests\Inventory\SetPrimaryInventoryItemPhotoRequest;
use App\Http\Requests\Inventory\UploadInventoryItemPhotoRequest;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Handles item photo upload, primary selection, file serving and deletion.
 */
final class PhotoController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        UploadInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        UploadInventoryItemPhoto $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $validated = $request->validated();
        $action->execute(
            $item,
            $request->file('photo'),
            $this->authenticatedUser($request),
            filter_var($validated['is_primary'] ?? false, FILTER_VALIDATE_BOOL),
            isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
        );

        $this->flashToast(__('inventory.toasts.photo_uploaded'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemPhoto $photo,
        DeleteInventoryItemPhoto $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($photo->inventory_item_id === $item->id, 404);
        $action->execute($photo, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.photo_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function primary(
        SetPrimaryInventoryItemPhotoRequest $request,
        Household $household,
        InventoryItem $item,
        InventoryItemPhoto $photo,
        SetPrimaryInventoryItemPhoto $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        abort_unless($photo->inventory_item_id === $item->id, 404);
        $action->execute($photo, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.photo_primary_set'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function file(Household $household, InventoryItemPhoto $photo): BinaryFileResponse
    {
        $item = $photo->item;
        $this->assertItemBelongsToHousehold($household, $item);
        $disk = Storage::disk($photo->disk);
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), ['Content-Type' => 'image/webp']);
    }
}
