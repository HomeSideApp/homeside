<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\AdjustInventoryStockData;
use App\Data\Inventory\InventoryStockAdjustmentResult;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryLotManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Performs a manual delta/set stock adjustment, reconciles bulk lots and applies restock rules.
 */
final class AdjustInventoryStock
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryLotManager $lots,
        private readonly EvaluateInventoryLowStock $lowStock,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, AdjustInventoryStockData $data, User $actor): InventoryStockAdjustmentResult
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($item->isArchived()) {
            throw ValidationException::withMessages([
                'item' => __('inventory.validation.item_archived'),
            ]);
        }

        if (! in_array($data->mode, ['delta', 'set'], true)) {
            throw ValidationException::withMessages([
                'mode' => __('inventory.validation.stock_mode_invalid'),
            ]);
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryStockAdjustmentResult {
            $unitsCount = $item->units()->count();
            $previousTotal = round((float) $item->quantity + $unitsCount, 2);
            $newTotal = $data->mode === 'delta'
                ? round($previousTotal + $data->quantity, 2)
                : round($data->quantity, 2);

            if ($newTotal < 0) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.stock_negative'),
                ]);
            }
            if ($newTotal + 0.0001 < $unitsCount) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.stock_below_units'),
                ]);
            }

            $newBulk = round($newTotal - $unitsCount, 2);
            $item->update(['quantity' => $newBulk]);
            $item->refresh();

            /** @var Collection<int, InventoryItemLocation> $existingLots */
            $existingLots = InventoryItemLocation::query()
                ->where('inventory_item_id', $item->id)
                ->where('quantity', '>', 0)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $lotsSum = round((float) $existingLots->sum('quantity'), 2);

            if ($existingLots->isNotEmpty()) {
                if ($newBulk + 0.0001 < $lotsSum) {
                    $this->lots->consumeFromLots($item, round($lotsSum - $newBulk, 2));
                } elseif ($newBulk > $lotsSum + 0.0001) {
                    $this->lots->addToLocation($item, $existingLots->first()->location_id, round($newBulk - $lotsSum, 2));
                }
            }

            $this->activity->execute($household, $item, 'item.stock_adjusted', $actor, __('inventory.activity.stock_adjusted', [
                'item' => $item->name,
                'from' => $previousTotal,
                'to' => $newTotal,
            ]), [
                'mode' => $data->mode,
                'quantity' => $data->quantity,
                'previous_total' => $previousTotal,
                'new_total' => $newTotal,
                'reason' => $data->reason,
                'notes' => $data->notes,
            ]);

            $evaluation = $this->lowStock->execute($item, $actor, true, $newTotal);

            return new InventoryStockAdjustmentResult(
                item: $item->refresh()->load(['category', 'lots.location', 'units', 'photos', 'restockRule', 'ownerMember']),
                previousTotal: $previousTotal,
                newTotal: $newTotal,
                lowStock: $evaluation['low_stock'],
                addedToList: $evaluation['added_to_list'],
                listItemId: $evaluation['list_item_id'],
                listName: $evaluation['list_name'],
            );
        });
    }
}
