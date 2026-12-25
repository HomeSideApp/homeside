<?php

namespace App\Actions\Inventory;

use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an empty, non-root storage location.
 */
final class DeleteInventoryLocation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLocation $location, User $actor): void
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        DB::transaction(function () use ($location, $household, $actor): void {
            if ($location->isRoot()) {
                throw ValidationException::withMessages([
                    'location' => __('inventory.validation.location_root_protected'),
                ]);
            }
            if ($location->children()->exists()) {
                throw ValidationException::withMessages([
                    'location' => __('inventory.validation.location_has_children'),
                ]);
            }
            if ($location->lots()->exists()) {
                throw ValidationException::withMessages([
                    'location' => __('inventory.validation.location_has_lots'),
                ]);
            }
            if ($location->units()->exists()) {
                throw ValidationException::withMessages([
                    'location' => __('inventory.validation.location_has_units'),
                ]);
            }

            $name = $location->name;
            $location->delete();

            $this->activity->execute($household, $location, 'location.deleted', $actor, __('inventory.activity.location_deleted', ['name' => $name]));
        });
    }
}
