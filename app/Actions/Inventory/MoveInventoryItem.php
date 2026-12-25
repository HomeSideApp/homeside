<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\MoveInventoryItemData;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryLotManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves bulk quantities and/or individualized units of an item to another location.
 */
final class MoveInventoryItem
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryLotManager $lots,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, MoveInventoryItemData $data, User $actor): InventoryItem
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($item->isArchived()) {
            throw ValidationException::withMessages([
                'item' => __('inventory.validation.item_archived'),
            ]);
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryItem {
            $target = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->find($data->locationId);
            if ($target === null) {
                throw ValidationException::withMessages([
                    'location_id' => __('inventory.validation.location_invalid'),
                ]);
            }

            if ($data->fromLocationId !== null) {
                $sourceExists = InventoryLocation::query()
                    ->where('household_id', $household->id)
                    ->whereKey($data->fromLocationId)
                    ->exists();
                if (! $sourceExists) {
                    throw ValidationException::withMessages([
                        'from_location_id' => __('inventory.validation.location_invalid'),
                    ]);
                }
                if ($data->fromLocationId === $target->id) {
                    throw ValidationException::withMessages([
                        'location_id' => __('inventory.validation.move_same_location'),
                    ]);
                }
            }

            $targetLotQuantity = round((float) (InventoryItemLocation::query()
                ->where('inventory_item_id', $item->id)
                ->where('location_id', $target->id)
                ->value('quantity') ?? 0), 2);

            $available = $data->fromLocationId !== null
                ? $this->lots->locatedBulk($item, $data->fromLocationId)
                : max(0.0, round((float) $item->quantity - $targetLotQuantity, 2));

            if ($data->quantityProvided) {
                $bulkAmount = round((float) $data->quantity, 2);
                if ($bulkAmount < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => __('inventory.validation.quantity_must_be_non_negative'),
                    ]);
                }
                if ($bulkAmount <= 0 && $data->unitIds === []) {
                    throw ValidationException::withMessages([
                        'quantity' => __('inventory.validation.move_nothing'),
                    ]);
                }
            } elseif ($data->unitIds !== []) {
                $bulkAmount = 0.0;
            } else {
                $bulkAmount = $available;
                if ($bulkAmount <= 0) {
                    throw ValidationException::withMessages([
                        'quantity' => __('inventory.validation.move_nothing'),
                    ]);
                }
            }

            if ($bulkAmount > $available + 0.0001) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.insufficient_bulk'),
                ]);
            }

            $units = collect();
            if ($data->unitIds !== []) {
                $units = InventoryItemUnit::query()
                    ->where('inventory_item_id', $item->id)
                    ->whereIn('id', $data->unitIds)
                    ->get();
                if ($units->count() !== count($data->unitIds)) {
                    throw ValidationException::withMessages([
                        'unit_ids' => __('inventory.validation.unit_invalid'),
                    ]);
                }
                foreach ($units as $unit) {
                    $unit->update(['location_id' => $target->id]);
                }
            }

            if ($bulkAmount > 0) {
                $this->lots->consumeFromLots(
                    $item,
                    $bulkAmount,
                    fromLocationId: $data->fromLocationId,
                    excludeLocationId: $data->fromLocationId === null ? $target->id : null,
                );
                $this->lots->addToLocation($item, $target->id, $bulkAmount, $data->notes);
            }

            $this->activity->execute($household, $item, 'item.moved', $actor, __('inventory.activity.item_moved', [
                'item' => $item->name,
                'location' => $target->name,
            ]), [
                'from_location_id' => $data->fromLocationId,
                'to_location_id' => $target->id,
                'quantity' => $bulkAmount,
                'unit_ids' => $data->unitIds,
                'notes' => $data->notes,
            ]);

            return $item->refresh()->load(['category', 'lots.location', 'units.location', 'photos', 'restockRule']);
        });
    }
}
