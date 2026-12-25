<?php

namespace App\Services\Inventory;

use App\Models\InventoryItemLocation;
use App\Models\InventoryLocation;

/**
 * Computes occupancy and contents summaries for a storage location.
 */
final class InventoryLocationStats
{
    /**
     * @return array{
     *     items_count: int,
     *     lots_count: int,
     *     units_count: int,
     *     occupancy: int,
     *     capacity_slots: int|null,
     *     occupancy_percentage: float|null,
     *     contents: list<array{item_id: string, name: string|null, code: string|null, lot_quantity: float, units_count: int}>
     * }
     */
    public function forLocation(InventoryLocation $location): array
    {
        if ($location->relationLoaded('lots')) {
            $lots = $location->lots->filter(fn (InventoryItemLocation $lot): bool => (float) $lot->quantity > 0)->values();
        } else {
            $lots = $location->lots()->where('quantity', '>', 0)->with('item')->get();
        }

        if ($location->relationLoaded('units')) {
            $units = $location->units;
        } else {
            $units = $location->units()->with('item')->get();
        }

        $contents = [];
        foreach ($lots as $lot) {
            $itemId = $lot->inventory_item_id;
            $contents[$itemId] ??= [
                'item_id' => $itemId,
                'name' => $lot->item->name,
                'code' => $lot->item->code,
                'lot_quantity' => 0.0,
                'units_count' => 0,
            ];
            $contents[$itemId]['lot_quantity'] = round($contents[$itemId]['lot_quantity'] + (float) $lot->quantity, 2);
        }
        foreach ($units as $unit) {
            $itemId = $unit->inventory_item_id;
            $contents[$itemId] ??= [
                'item_id' => $itemId,
                'name' => $unit->item->name,
                'code' => $unit->item->code,
                'lot_quantity' => 0.0,
                'units_count' => 0,
            ];
            $contents[$itemId]['units_count']++;
        }

        $lotsCount = $lots->count();
        $unitsCount = $units->count();
        $occupancy = $lotsCount + $unitsCount;
        $capacity = $location->capacity_slots;
        $percentage = $capacity !== null && $capacity > 0
            ? round(($occupancy / $capacity) * 100, 1)
            : null;

        return [
            'items_count' => count($contents),
            'lots_count' => $lotsCount,
            'units_count' => $unitsCount,
            'occupancy' => $occupancy,
            'capacity_slots' => $capacity,
            'occupancy_percentage' => $percentage,
            'contents' => array_values($contents),
        ];
    }
}
