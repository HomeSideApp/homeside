<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItemRelation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an inventory item relation.
 */
final class DeleteInventoryRelation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItemRelation $relation, User $actor): void
    {
        $item = $relation->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($relation, $item, $household, $actor): void {
            $relationId = $relation->id;
            $relation->delete();

            $this->activity->execute($household, $item, 'relation.deleted', $actor, __('inventory.activity.relation_deleted', ['item' => $item->name]), [
                'relation_id' => $relationId,
            ]);
        });
    }
}
