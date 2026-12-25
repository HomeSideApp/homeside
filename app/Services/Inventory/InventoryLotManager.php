<?php

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Low-level helpers for reading and mutating the bulk lot rows of an item.
 */
final class InventoryLotManager
{
    public function locatedBulk(InventoryItem $item, ?string $fromLocationId = null): float
    {
        $sum = InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->when($fromLocationId !== null, fn ($query) => $query->where('location_id', $fromLocationId))
            ->where('quantity', '>', 0)
            ->sum('quantity');

        return round((float) $sum, 2);
    }

    public function unlocatedBulk(InventoryItem $item): float
    {
        return max(0.0, round((float) $item->quantity - $this->locatedBulk($item), 2));
    }

    public function addToLocation(
        InventoryItem $item,
        string $locationId,
        float $quantity,
        ?string $notes = null,
        ?string $defaultNotes = null,
    ): InventoryItemLocation {
        $lot = InventoryItemLocation::query()->firstOrNew([
            'inventory_item_id' => $item->id,
            'location_id' => $locationId,
        ]);
        $lot->quantity = round((float) ($lot->quantity ?? 0) + $quantity, 2);
        if ($notes !== null) {
            $lot->notes = $notes;
        } elseif ($lot->notes === null && $defaultNotes !== null) {
            $lot->notes = $defaultNotes;
        }
        $lot->save();

        return $lot;
    }

    /**
     * Consume quantity from positive lots in deterministic order, optionally filtered/excluded.
     * Returns how much was consumed from lots; the caller is responsible for any unlocated remainder.
     */
    public function consumeFromLots(
        InventoryItem $item,
        float $quantity,
        ?string $fromLocationId = null,
        ?string $excludeLocationId = null,
    ): float {
        $remaining = round($quantity, 2);
        if ($remaining <= 0) {
            return 0.0;
        }

        /** @var Collection<int, InventoryItemLocation> $lots */
        $lots = InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->when($fromLocationId !== null, fn ($query) => $query->where('location_id', $fromLocationId))
            ->when($excludeLocationId !== null, fn ($query) => $query->where('location_id', '!=', $excludeLocationId))
            ->where('quantity', '>', 0)
            ->orderBy('created_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $consumed = 0.0;
        foreach ($lots as $lot) {
            if ($remaining <= 0) {
                break;
            }
            $take = min((float) $lot->quantity, $remaining);
            $newQuantity = round((float) $lot->quantity - $take, 2);
            if ($newQuantity <= 0.0001) {
                $lot->delete();
            } else {
                $lot->update(['quantity' => $newQuantity]);
            }
            $consumed += $take;
            $remaining = round($remaining - $take, 2);
        }

        return round($consumed, 2);
    }

    /**
     * Move all bulk quantity of the item to a target location (other lots are cleared).
     */
    public function concentrateAtLocation(InventoryItem $item, string $locationId, ?string $notes = null): void
    {
        $totalBulk = round((float) $item->quantity, 2);

        InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', '!=', $locationId)
            ->delete();

        $existing = InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', $locationId)
            ->first();

        if ($totalBulk <= 0) {
            $existing?->delete();

            return;
        }

        if ($existing === null) {
            InventoryItemLocation::query()->create([
                'inventory_item_id' => $item->id,
                'location_id' => $locationId,
                'quantity' => $totalBulk,
                'notes' => $notes,
            ]);

            return;
        }

        $existing->update([
            'quantity' => $totalBulk,
            'notes' => $notes ?? $existing->notes,
        ]);
    }
}
