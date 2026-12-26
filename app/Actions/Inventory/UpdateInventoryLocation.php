<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryLocationData;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates a storage location without changing its parent or hierarchy.
 */
final class UpdateInventoryLocation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLocation $location, InventoryLocationData $data, User $actor): InventoryLocation
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        if (! $location->isRoot() && $data->type === InventoryLocationType::Home) {
            throw ValidationException::withMessages([
                'type' => __('inventory.validation.location_home_reserved'),
            ]);
        }

        if ($location->isRoot() && $data->type !== InventoryLocationType::Home) {
            throw ValidationException::withMessages([
                'type' => __('inventory.validation.location_root_type_fixed'),
            ]);
        }

        $customType = $data->customType !== null ? trim($data->customType) : null;
        if ($data->type === InventoryLocationType::Custom && ($customType === null || $customType === '')) {
            throw ValidationException::withMessages([
                'custom_type' => __('inventory.validation.location_custom_type_required'),
            ]);
        }
        if ($data->type !== InventoryLocationType::Custom) {
            $customType = null;
        }

        return DB::transaction(function () use ($location, $data, $customType, $household, $actor): InventoryLocation {
            $duplicate = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->whereKeyNot($location->id)
                ->when(
                    $location->parent_id === null,
                    fn ($query) => $query->whereNull('parent_id'),
                    fn ($query) => $query->where('parent_id', $location->parent_id),
                )
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($data->name)])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => __('inventory.validation.location_name_taken'),
                ]);
            }

            $location->update([
                'name' => $data->name,
                'type' => $data->type,
                'custom_type' => $customType,
                'description' => $data->description,
                'capacity_slots' => $data->capacitySlots,
                'photo_path' => $data->photoPath ?? $location->photo_path,
                'tags' => $data->tags,
                'sort_order' => $data->sortOrder,
                'last_reviewed_at' => $data->lastReviewedAt,
            ]);

            $this->activity->execute($household, $location, 'location.updated', $actor, __('inventory.activity.location_updated', ['name' => $location->name]));

            return $location->refresh();
        });
    }
}
