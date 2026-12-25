<?php

namespace App\Actions\Inventory;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;

/**
 * Resolves manual, QR or deep-link inventory codes to the matching item or location.
 */
final class ResolveInventoryCode
{
    public function execute(string $rawCode, Household|string|null $household = null): InventoryItem|InventoryLocation|null
    {
        $code = trim($rawCode);
        if ($code === '') {
            return null;
        }

        $householdId = $household instanceof Household ? $household->id : $household;
        $type = null;

        if (str_starts_with($code, 'homeside://inv/')) {
            $type = 'item';
            $code = substr($code, strlen('homeside://inv/'));
        } elseif (str_starts_with($code, 'homeside://loc/')) {
            $type = 'location';
            $code = substr($code, strlen('homeside://loc/'));
        }

        $code = trim($code);
        if ($code === '') {
            return null;
        }

        if ($type === 'location' || ($type === null && str_starts_with($code, 'LOC-'))) {
            return InventoryLocation::query()
                ->when($householdId !== null, fn ($query) => $query->where('household_id', $householdId))
                ->where('qr_code', $code)
                ->first();
        }

        $item = InventoryItem::query()
            ->when($householdId !== null, fn ($query) => $query->where('household_id', $householdId))
            ->where(function ($query) use ($code): void {
                $query->where('code', $code)->orWhere('barcode', $code);
            })
            ->first();

        if ($item !== null) {
            return $item;
        }

        $unit = InventoryItemUnit::query()
            ->where('qr_code', $code)
            ->whereHas('item', fn ($query) => $query->when($householdId !== null, fn ($inner) => $inner->where('household_id', $householdId)))
            ->with('item')
            ->first();
        if ($unit?->item !== null) {
            return $unit->item;
        }

        if ($type === null) {
            return InventoryLocation::query()
                ->when($householdId !== null, fn ($query) => $query->where('household_id', $householdId))
                ->where('qr_code', $code)
                ->first();
        }

        return null;
    }
}
