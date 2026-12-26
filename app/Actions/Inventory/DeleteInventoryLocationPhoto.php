<?php

namespace App\Actions\Inventory;

use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes a storage location photo file and clears its photo path.
 */
final class DeleteInventoryLocationPhoto
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLocation $location, User $actor): InventoryLocation
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        return DB::transaction(function () use ($location, $actor, $household): InventoryLocation {
            $path = $location->photo_path;
            if (! is_string($path) || $path === '') {
                return $location->refresh();
            }

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }

            $location->update(['photo_path' => null]);

            $this->activity->execute(
                $household,
                $location,
                'location.photo_removed',
                $actor,
                __('inventory.activity.location_photo_removed', ['name' => $location->name]),
                ['photo_path' => $path],
            );

            return $location->refresh();
        });
    }
}
