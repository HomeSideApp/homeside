<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryItemPhoto;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryPhotoProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Normalizes an uploaded item photo to webp and stores it in the item's gallery.
 */
final class UploadInventoryItemPhoto
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryPhotoProcessor $processor,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(
        InventoryItem $item,
        UploadedFile $file,
        User $actor,
        bool $isPrimary = false,
        ?int $sortOrder = null,
    ): InventoryItemPhoto {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        return DB::transaction(function () use ($item, $file, $actor, $household, $isPrimary, $sortOrder): InventoryItemPhoto {
            $stored = $this->processor->store($item, $file);
            $photosCount = InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->count();
            $makePrimary = $isPrimary || $photosCount === 0;

            if ($makePrimary) {
                InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->update(['is_primary' => false]);
            }

            $photo = InventoryItemPhoto::query()->create([
                'inventory_item_id' => $item->id,
                'disk' => $stored['disk'],
                'path' => $stored['path'],
                'sort_order' => $sortOrder ?? $photosCount,
                'is_primary' => $makePrimary,
                'uploaded_by' => $actor->id,
            ]);

            $this->activity->execute($household, $item, 'photo.uploaded', $actor, __('inventory.activity.photo_uploaded', [
                'item' => $item->name,
            ]), ['photo_id' => $photo->id, 'is_primary' => $makePrimary]);

            return $photo->refresh()->load('uploader');
        });
    }
}
