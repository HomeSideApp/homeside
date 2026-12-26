<?php

namespace App\Actions\Inventory;

use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryPhotoProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Stores a normalized webp photo for a storage location, replacing the previous file.
 */
final class UploadInventoryLocationPhoto
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryPhotoProcessor $processor,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLocation $location, UploadedFile $file, User $actor): InventoryLocation
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        return DB::transaction(function () use ($location, $file, $actor, $household): InventoryLocation {
            $oldPath = $location->photo_path;
            $stored = $this->processor->storeForLocation($location, $file);

            if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $stored['path']) {
                if (Storage::disk('local')->exists($oldPath)) {
                    Storage::disk('local')->delete($oldPath);
                }
            }

            $location->update(['photo_path' => $stored['path']]);

            $this->activity->execute(
                $household,
                $location,
                'location.photo_updated',
                $actor,
                __('inventory.activity.location_photo_updated', ['name' => $location->name]),
                ['photo_path' => $stored['path']],
            );

            return $location->refresh();
        });
    }
}
