<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\CreateInventoryRelationData;
use App\Models\InventoryItem;
use App\Models\InventoryItemRelation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Links an item to another item of the same household (accessory, spare, consumable...).
 */
final class CreateInventoryRelation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, CreateInventoryRelationData $data, User $actor): InventoryItemRelation
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($data->relatedItemId === $item->id) {
            throw ValidationException::withMessages([
                'related_item_id' => __('inventory.validation.relation_self'),
            ]);
        }

        $relatedExists = InventoryItem::query()
            ->where('household_id', $household->id)
            ->whereKey($data->relatedItemId)
            ->exists();
        if (! $relatedExists) {
            throw ValidationException::withMessages([
                'related_item_id' => __('inventory.validation.relation_item_invalid'),
            ]);
        }

        if ($data->quantity !== null && $data->quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.validation.quantity_must_be_positive'),
            ]);
        }
        if ($data->replacementIntervalDays !== null && $data->replacementIntervalDays < 1) {
            throw ValidationException::withMessages([
                'replacement_interval_days' => __('inventory.validation.replacement_interval_invalid'),
            ]);
        }

        $duplicate = InventoryItemRelation::query()
            ->where('inventory_item_id', $item->id)
            ->where('related_item_id', $data->relatedItemId)
            ->where('type', $data->type)
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages([
                'related_item_id' => __('inventory.validation.relation_duplicate'),
            ]);
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryItemRelation {
            $relation = InventoryItemRelation::query()->create([
                'inventory_item_id' => $item->id,
                'related_item_id' => $data->relatedItemId,
                'type' => $data->type,
                'quantity' => $data->quantity,
                'replacement_interval_days' => $data->replacementIntervalDays,
                'notes' => $data->notes,
            ]);

            $this->activity->execute($household, $item, 'relation.created', $actor, __('inventory.activity.relation_created', [
                'item' => $item->name,
                'type' => $data->type->value,
            ]), ['relation_id' => $relation->id, 'related_item_id' => $data->relatedItemId]);

            return $relation->refresh()->load('relatedItem');
        });
    }
}
