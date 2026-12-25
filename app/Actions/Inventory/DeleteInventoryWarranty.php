<?php

namespace App\Actions\Inventory;

use App\Models\InventoryWarranty;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a warranty record from an inventory item.
 */
final class DeleteInventoryWarranty
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryWarranty $warranty, User $actor): void
    {
        $item = $warranty->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($warranty, $item, $household, $actor): void {
            $name = $warranty->name;
            $warrantyId = $warranty->id;
            $warranty->delete();

            $this->activity->execute($household, $item, 'warranty.deleted', $actor, __('inventory.activity.warranty_deleted', [
                'item' => $item->name,
                'warranty' => $name,
            ]), ['warranty_id' => $warrantyId]);
        });
    }
}
