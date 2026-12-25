<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryWarrantyData;
use App\Models\InventoryDocument;
use App\Models\InventoryWarranty;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates a warranty record attached to an inventory item.
 */
final class UpdateInventoryWarranty
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryWarranty $warranty, InventoryWarrantyData $data, User $actor): InventoryWarranty
    {
        $item = $warranty->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($data->startsAt !== null && $data->expiresAt !== null
            && $data->expiresAt->startOfDay()->lte($data->startsAt->startOfDay())) {
            throw ValidationException::withMessages([
                'expires_at' => __('inventory.validation.warranty_expiry_before_start'),
            ]);
        }
        if ($data->documentId !== null
            && ! InventoryDocument::query()->where('inventory_item_id', $item->id)->whereKey($data->documentId)->exists()) {
            throw ValidationException::withMessages([
                'document_id' => __('inventory.validation.warranty_document_invalid'),
            ]);
        }

        return DB::transaction(function () use ($warranty, $item, $data, $household, $actor): InventoryWarranty {
            $warranty->update([
                'name' => $data->name,
                'provider' => $data->provider,
                'starts_at' => $data->startsAt,
                'expires_at' => $data->expiresAt,
                'coverage_terms' => $data->coverageTerms,
                'reminder_days_before' => max(0, $data->reminderDaysBefore),
                'is_active' => $data->isActive,
                'document_id' => $data->documentId,
            ]);

            $this->activity->execute($household, $item, 'warranty.updated', $actor, __('inventory.activity.warranty_updated', [
                'item' => $item->name,
                'warranty' => $warranty->name,
            ]), ['warranty_id' => $warranty->id]);

            return $warranty->refresh()->load('document');
        });
    }
}
