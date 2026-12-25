<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Removes the restock rule of an item.
 */
final class DeleteRestockRule
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, User $actor): void
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($item, $household, $actor): void {
            $item->restockRule()->delete();
            $this->activity->execute($household, $item, 'restock_rule.deleted', $actor, __('inventory.activity.restock_rule_deleted', ['item' => $item->name]));
        });
    }
}
