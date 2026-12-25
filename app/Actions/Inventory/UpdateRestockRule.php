<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryRestockRuleData;
use App\Models\InventoryItem;
use App\Models\InventoryRestockRule;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Upserts the restock thresholds and shopping-list automation rule of an item.
 */
final class UpdateRestockRule
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, InventoryRestockRuleData $data, User $actor): InventoryRestockRule
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($data->minQuantity < 0 || ($data->targetQuantity !== null && $data->targetQuantity < 0) || ($data->warningThreshold !== null && $data->warningThreshold < 0)) {
            throw ValidationException::withMessages([
                'min_quantity' => __('inventory.validation.restock_quantity_invalid'),
            ]);
        }

        if ($data->defaultShoppingListId !== null) {
            $listIsValid = ShoppingList::query()
                ->whereKey($data->defaultShoppingListId)
                ->where('household_id', $household->id)
                ->exists();
            if (! $listIsValid) {
                throw ValidationException::withMessages([
                    'default_shopping_list_id' => __('inventory.validation.restock_list_invalid'),
                ]);
            }
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryRestockRule {
            $rule = InventoryRestockRule::query()->updateOrCreate(
                ['inventory_item_id' => $item->id],
                [
                    'min_quantity' => $data->minQuantity,
                    'target_quantity' => $data->targetQuantity,
                    'warning_threshold' => $data->warningThreshold,
                    'default_shopping_list_id' => $data->defaultShoppingListId,
                    'alerts_enabled' => $data->alertsEnabled,
                    'auto_add_to_shopping_list' => $data->autoAddToShoppingList,
                ],
            );

            $this->activity->execute($household, $item, 'restock_rule.updated', $actor, __('inventory.activity.restock_rule_updated', ['item' => $item->name]));

            return $rule->refresh();
        });
    }
}
