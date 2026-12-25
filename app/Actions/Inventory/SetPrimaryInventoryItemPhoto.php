<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItemPhoto;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Marks a photo as the primary thumbnail of an item.
 */
final class SetPrimaryInventoryItemPhoto
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItemPhoto $photo, User $actor): InventoryItemPhoto
    {
        $item = $photo->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        return DB::transaction(function () use ($photo, $item, $household, $actor): InventoryItemPhoto {
            InventoryItemPhoto::query()
                ->where('inventory_item_id', $item->id)
                ->whereKeyNot($photo->id)
                ->update(['is_primary' => false]);

            $photo->update(['is_primary' => true]);

            $this->activity->execute($household, $item, 'photo.primary_set', $actor, __('inventory.activity.photo_primary_set', [
                'item' => $item->name,
            ]), ['photo_id' => $photo->id]);

            return $photo->refresh()->load('uploader');
        });
    }
}
