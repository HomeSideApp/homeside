<?php

namespace App\Services\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Produces human-readable sequential codes for inventory items and locations.
 *
 * Item codes look like `HS-INV-0001` and location codes look like
 * `LOC-ROO-01`. Sequences are scoped to a household, while the underlying
 * columns are globally unique, so a code already taken by another household
 * falls back to the next globally free value.
 */
final class InventoryCodeGenerator
{
    private const int ITEM_SEQUENCE_START = 1;

    private const int ITEM_SEQUENCE_PADDING = 4;

    private const int LOCATION_SEQUENCE_START = 1;

    private const int LOCATION_SEQUENCE_PADDING = 2;

    private const int MAX_UNIQUE_ATTEMPTS = 10000;

    /**
     * Generate the next item code for a household.
     */
    public function nextItemCode(Household|string $household): string
    {
        $householdId = $household instanceof Household ? $household->id : $household;

        /** @var string $code */
        $code = Cache::lock('inventory:item-code:global', 10)->block(10, function () use ($householdId): string {
            return DB::transaction(function () use ($householdId): string {
                Household::query()->whereKey($householdId)->lockForUpdate()->first();

                /** @var Collection<int, string> $codes */
                $codes = InventoryItem::query()
                    ->where('household_id', $householdId)
                    ->where('code', 'like', 'HS-INV-%')
                    ->pluck('code');

                $next = self::ITEM_SEQUENCE_START;
                foreach ($codes as $existing) {
                    if (preg_match('/^HS-INV-(\d+)$/', $existing, $matches) === 1) {
                        $next = max($next, ((int) $matches[1]) + 1);
                    }
                }

                return $this->firstGloballyFreeItemCode($next);
            });
        });

        return $code;
    }

    /**
     * Generate the next location code for a household and location type.
     */
    public function nextLocationCode(Household|string $household, InventoryLocationType $type): string
    {
        $householdId = $household instanceof Household ? $household->id : $household;
        $prefix = 'LOC-'.$type->abbreviation().'-';

        /** @var string $code */
        $code = Cache::lock('inventory:location-code:'.$type->value, 10)->block(10, function () use ($householdId, $prefix): string {
            return DB::transaction(function () use ($householdId, $prefix): string {
                Household::query()->whereKey($householdId)->lockForUpdate()->first();

                /** @var Collection<int, string> $codes */
                $codes = InventoryLocation::query()
                    ->where('household_id', $householdId)
                    ->where('qr_code', 'like', $prefix.'%')
                    ->pluck('qr_code');

                $next = self::LOCATION_SEQUENCE_START;
                foreach ($codes as $existing) {
                    if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $existing, $matches) === 1) {
                        $next = max($next, ((int) $matches[1]) + 1);
                    }
                }

                return $this->firstGloballyFreeLocationCode($prefix, $next);
            });
        });

        return $code;
    }

    /**
     * Generate the next individualized unit QR code for an item (e.g. HS-INV-0001-01).
     */
    public function nextUnitCode(InventoryItem $item, int $start = 1): string
    {
        $prefix = $item->code.'-';

        /** @var Collection<int, string> $codes */
        $codes = InventoryItemUnit::query()
            ->where('qr_code', 'like', $prefix.'%')
            ->pluck('qr_code');

        $next = max(1, $start);
        foreach ($codes as $existing) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $existing, $matches) === 1) {
                $next = max($next, ((int) $matches[1]) + 1);
            }
        }

        for ($attempt = 0; $attempt < self::MAX_UNIQUE_ATTEMPTS; $attempt++, $next++) {
            $candidate = $prefix.str_pad((string) $next, self::LOCATION_SEQUENCE_PADDING, '0', STR_PAD_LEFT);

            if (! InventoryItemUnit::query()->where('qr_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to allocate a unique inventory unit code.');
    }

    private function firstGloballyFreeItemCode(int $next): string
    {
        for ($attempt = 0; $attempt < self::MAX_UNIQUE_ATTEMPTS; $attempt++, $next++) {
            $candidate = sprintf('HS-INV-%0'.self::ITEM_SEQUENCE_PADDING.'d', $next);

            if (! InventoryItem::query()->where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to allocate a unique inventory item code.');
    }

    private function firstGloballyFreeLocationCode(string $prefix, int $next): string
    {
        for ($attempt = 0; $attempt < self::MAX_UNIQUE_ATTEMPTS; $attempt++, $next++) {
            $candidate = $prefix.str_pad((string) $next, self::LOCATION_SEQUENCE_PADDING, '0', STR_PAD_LEFT);

            if (! InventoryLocation::query()->where('qr_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to allocate a unique inventory location code.');
    }
}
