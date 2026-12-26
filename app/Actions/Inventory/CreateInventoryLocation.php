<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryLocationData;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryCodeGenerator;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a storage location below an existing parent with a generated QR code.
 */
final class CreateInventoryLocation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryCodeGenerator $codes,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(Household|string $household, InventoryLocationData $data, User $actor): InventoryLocation
    {
        $householdModel = $this->guard->assertWrite($actor, $household);

        if ($data->type === InventoryLocationType::Home) {
            throw ValidationException::withMessages([
                'type' => __('inventory.validation.location_home_reserved'),
            ]);
        }

        $customType = $this->normalizeCustomType($data);

        if ($data->parentId === null) {
            throw ValidationException::withMessages([
                'parent_id' => __('inventory.validation.location_parent_required'),
            ]);
        }

        return DB::transaction(function () use ($householdModel, $data, $customType, $actor): InventoryLocation {
            $parent = InventoryLocation::query()
                ->where('household_id', $householdModel->id)
                ->find($data->parentId);

            if ($parent === null) {
                throw ValidationException::withMessages([
                    'parent_id' => __('inventory.validation.location_parent_invalid'),
                ]);
            }

            $this->assertSiblingNameFree($householdModel->id, $parent->id, $data->name);

            $id = (string) Str::uuid();
            $parentPath = is_string($parent->path) && $parent->path !== '' ? $parent->path : '/'.$parent->id.'/';
            if (! str_ends_with($parentPath, '/')) {
                $parentPath .= '/';
            }

            $location = new InventoryLocation([
                'household_id' => $householdModel->id,
                'parent_id' => $parent->id,
                'name' => $data->name,
                'type' => $data->type,
                'custom_type' => $customType,
                'path' => $parentPath.$id.'/',
                'depth' => $parent->depth + 1,
                'description' => $data->description,
                'capacity_slots' => $data->capacitySlots,
                'photo_path' => $data->photoPath,
                'tags' => $data->tags,
                'qr_code' => $this->codes->nextLocationCode($householdModel->id, $data->type),
                'sort_order' => $data->sortOrder,
                'last_reviewed_at' => $data->lastReviewedAt,
                'created_by' => $actor->id,
            ]);
            $location->id = $id;
            $location->save();

            $this->activity->execute($householdModel, $location, 'location.created', $actor, __('inventory.activity.location_created', ['name' => $location->name]));

            return $location;
        });
    }

    private function normalizeCustomType(InventoryLocationData $data): ?string
    {
        $customType = $data->customType !== null ? trim($data->customType) : null;

        if ($data->type === InventoryLocationType::Custom && ($customType === null || $customType === '')) {
            throw ValidationException::withMessages([
                'custom_type' => __('inventory.validation.location_custom_type_required'),
            ]);
        }

        return $data->type === InventoryLocationType::Custom ? $customType : null;
    }

    private function assertSiblingNameFree(string $householdId, string $parentId, string $name, ?string $ignoreId = null): void
    {
        $duplicate = InventoryLocation::query()
            ->where('household_id', $householdId)
            ->where('parent_id', $parentId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => __('inventory.validation.location_name_taken'),
            ]);
        }
    }
}
