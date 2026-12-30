<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\User;
use App\Services\Inventory\InventoryLotManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Safely consumes bulk stock for a task finalization without touching existing
 * inventory adjustment behavior. Stock never becomes negative and positive
 * location lots are reduced deterministically.
 */
final class ConsumeInventoryStock
{
    public function __construct(
        private readonly InventoryLotManager $lots,
        private readonly LogInventoryActivity $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function execute(
        InventoryItem $item,
        float $quantity,
        ?User $actor = null,
        ?string $reason = null,
        array $meta = [],
    ): InventoryItem {
        $quantity = round($quantity, 2);
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'The consumed quantity must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($item, $quantity, $actor, $reason, $meta): InventoryItem {
            $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                throw ValidationException::withMessages([
                    'item' => __('inventory.validation.item_archived'),
                ]);
            }

            $previousBulk = round((float) $locked->quantity, 2);
            if ($previousBulk + 0.0001 < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.stock_negative'),
                ]);
            }

            $newBulk = round($previousBulk - $quantity, 2);
            $locked->update(['quantity' => $newBulk]);
            $locked->refresh();

            $lotsSum = round((float) InventoryItemLocation::query()
                ->where('inventory_item_id', $locked->id)
                ->where('quantity', '>', 0)
                ->sum('quantity'), 2);
            if ($lotsSum > 0) {
                $this->lots->consumeFromLots($locked, min($quantity, $lotsSum));
            }

            $this->activity->execute(
                $locked->household_id,
                $locked,
                'item.stock_consumed',
                $actor,
                __('inventory.activity.stock_adjusted', [
                    'item' => $locked->name,
                    'from' => $previousBulk,
                    'to' => $newBulk,
                ]),
                array_merge([
                    'quantity' => $quantity,
                    'previous_total' => $previousBulk,
                    'new_total' => $newBulk,
                    'reason' => $reason,
                ], $meta),
            );

            return $locked->refresh();
        });
    }
}
