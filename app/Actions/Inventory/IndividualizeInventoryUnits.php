<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\IndividualizeInventoryUnitsData;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryCodeGenerator;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns located bulk quantity into individualized units with their own QR and optional serial numbers.
 */
final class IndividualizeInventoryUnits
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryCodeGenerator $codes,
        private readonly LogInventoryActivity $activity,
    ) {}

    /** @return Collection<int, InventoryItemUnit> */
    public function execute(InventoryItem $item, IndividualizeInventoryUnitsData $data, User $actor): Collection
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($item->isArchived()) {
            throw ValidationException::withMessages([
                'item' => __('inventory.validation.item_archived'),
            ]);
        }

        if ($data->count < 1) {
            throw ValidationException::withMessages([
                'count' => __('inventory.validation.count_min'),
            ]);
        }

        if ($data->locationId !== null) {
            $locationExists = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->whereKey($data->locationId)
                ->exists();
            if (! $locationExists) {
                throw ValidationException::withMessages([
                    'location_id' => __('inventory.validation.location_invalid'),
                ]);
            }
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): Collection {
            /** @var Collection<int, InventoryItemLocation> $lots */
            $lots = InventoryItemLocation::query()
                ->where('inventory_item_id', $item->id)
                ->where('quantity', '>', 0)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = round((float) $lots->sum('quantity'), 2);
            if ($available + 0.0001 < $data->count) {
                throw ValidationException::withMessages([
                    'count' => __('inventory.validation.insufficient_located_bulk'),
                ]);
            }

            $serialPrefix = $data->serialPrefix !== null ? rtrim(trim($data->serialPrefix), '-') : null;
            $nextSerial = $serialPrefix !== null ? $this->nextSerialNumber($item, $serialPrefix) : 1;

            $created = new Collection;
            for ($i = 0; $i < $data->count; $i++) {
                $lot = $lots->first(fn (InventoryItemLocation $lot): bool => (float) $lot->quantity > 0);
                if ($lot === null) {
                    throw ValidationException::withMessages([
                        'count' => __('inventory.validation.insufficient_located_bulk'),
                    ]);
                }

                $remaining = round((float) $lot->quantity - 1, 2);
                if ($remaining <= 0.0001) {
                    $lot->delete();
                } else {
                    $lot->update(['quantity' => $remaining]);
                }

                $locationId = $data->locationId ?? $lot->location_id;
                $serialNumber = $serialPrefix !== null
                    ? $serialPrefix.'-'.str_pad((string) ($nextSerial + $i), 2, '0', STR_PAD_LEFT)
                    : null;

                $unit = InventoryItemUnit::query()->create([
                    'inventory_item_id' => $item->id,
                    'location_id' => $locationId,
                    'qr_code' => $this->codes->nextUnitCode($item),
                    'serial_number' => $serialNumber,
                    'condition' => $item->condition,
                ]);
                $created->push($unit);
            }

            $newBulk = round((float) $item->quantity - $data->count, 2);
            if ($newBulk < 0) {
                $newBulk = 0.0;
            }
            $item->update(['quantity' => $newBulk]);

            $this->activity->execute($household, $item, 'item.units_individualized', $actor, __('inventory.activity.units_individualized', [
                'item' => $item->name,
                'count' => $data->count,
            ]), [
                'count' => $data->count,
                'unit_ids' => $created->pluck('id')->all(),
                'serial_prefix' => $data->serialPrefix,
                'location_id' => $data->locationId,
                'copy_documents' => $data->copyDocuments,
            ]);

            return $created;
        });
    }

    private function nextSerialNumber(InventoryItem $item, string $prefix): int
    {
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        $max = 0;
        foreach ($item->units()->whereNotNull('serial_number')->pluck('serial_number') as $serial) {
            if (is_string($serial) && preg_match($pattern, $serial, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max + 1;
    }
}
