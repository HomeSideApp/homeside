<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\AssignItemsToLocationData;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryLotManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves existing items' bulk quantities into a target storage location.
 */
final class AssignItemsToLocation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryLotManager $lots,
        private readonly LogInventoryActivity $activity,
    ) {}

    /** @return Collection<int, InventoryItem> */
    public function execute(InventoryLocation $location, AssignItemsToLocationData $data, User $actor): Collection
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        if ($data->items === []) {
            throw ValidationException::withMessages([
                'items' => __('inventory.validation.assign_items_required'),
            ]);
        }

        return DB::transaction(function () use ($location, $data, $household, $actor): Collection {
            $items = new Collection;

            foreach ($data->items as $index => $entry) {
                $item = InventoryItem::query()
                    ->where('household_id', $household->id)
                    ->find($entry['item_id']);

                if ($item === null) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.item_id' => __('inventory.validation.assign_item_invalid'),
                    ]);
                }
                if ($item->isArchived()) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.item_id' => __('inventory.validation.item_archived'),
                    ]);
                }

                $bulk = round((float) $item->quantity, 2);
                if ($bulk <= 0) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.quantity' => __('inventory.validation.insufficient_bulk'),
                    ]);
                }

                if ($entry['quantity'] === null) {
                    $this->lots->concentrateAtLocation($item, $location->id, $data->notes);
                } else {
                    $requested = round($entry['quantity'], 2);
                    if ($requested <= 0) {
                        throw ValidationException::withMessages([
                            'items.'.$index.'.quantity' => __('inventory.validation.quantity_must_be_positive'),
                        ]);
                    }

                    $targetLotQuantity = round((float) (InventoryItemLocation::query()
                        ->where('inventory_item_id', $item->id)
                        ->where('location_id', $location->id)
                        ->value('quantity') ?? 0), 2);
                    $availableOutside = round($bulk - $targetLotQuantity, 2);

                    if ($requested > $availableOutside + 0.0001) {
                        throw ValidationException::withMessages([
                            'items.'.$index.'.quantity' => __('inventory.validation.insufficient_bulk'),
                        ]);
                    }

                    $this->lots->consumeFromLots($item, $requested, excludeLocationId: $location->id);
                    $this->lots->addToLocation($item, $location->id, $requested, $data->notes);
                }

                $this->activity->execute($household, $item, 'item.assigned_to_location', $actor, __('inventory.activity.item_assigned_to_location', [
                    'item' => $item->name,
                    'location' => $location->name,
                ]), [
                    'location_id' => $location->id,
                    'quantity' => $entry['quantity'],
                    'notes' => $data->notes,
                ]);

                $items->push($item->refresh()->load(['lots', 'units']));
            }

            return $items;
        });
    }
}
