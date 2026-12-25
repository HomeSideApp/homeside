<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItemPhoto;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an item photo and promotes a fallback primary photo when needed.
 */
final class DeleteInventoryItemPhoto
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItemPhoto $photo, User $actor): void
    {
        $item = $photo->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($photo, $item, $household, $actor): void {
            $wasPrimary = $photo->is_primary;
            $disk = $photo->disk;
            $path = $photo->path;
            $photoId = $photo->id;

            $photo->delete();

            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }

            if ($wasPrimary) {
                $next = InventoryItemPhoto::query()
                    ->where('inventory_item_id', $item->id)
                    ->orderBy('sort_order')
                    ->orderBy('created_at')
                    ->first();
                $next?->update(['is_primary' => true]);
            }

            $this->activity->execute($household, $item, 'photo.deleted', $actor, __('inventory.activity.photo_deleted', [
                'item' => $item->name,
            ]), ['photo_id' => $photoId]);
        });
    }
}
