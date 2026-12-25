<?php

namespace App\Actions\Inventory;

use App\Actions\ShoppingLists\AddListItem;
use App\Events\Inventory\InventoryLowStockDetected;
use App\Models\InventoryItem;
use App\Models\InventoryRestockRule;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;

/**
 * Evaluates the low-stock rule of an item, dispatches the alert event and optionally adds it to the configured shopping list.
 */
final class EvaluateInventoryLowStock
{
    public function __construct(private readonly AddListItem $addListItem) {}

    /**
     * @return array{low_stock: bool, added_to_list: bool, list_item_id: string|null, list_name: string|null}
     */
    public function execute(
        InventoryItem $item,
        ?User $actor = null,
        bool $allowShoppingListAdd = false,
        ?float $stock = null,
    ): array {
        $result = [
            'low_stock' => false,
            'added_to_list' => false,
            'list_item_id' => null,
            'list_name' => null,
        ];

        /** @var InventoryRestockRule|null $rule */
        $rule = InventoryRestockRule::query()
            ->where('inventory_item_id', $item->id)
            ->with('defaultShoppingList')
            ->first();

        if ($rule === null) {
            return $result;
        }

        $currentStock = $stock ?? round((float) $item->quantity + (float) $item->units()->count(), 2);
        if (! $rule->triggersLowStock($currentStock)) {
            return $result;
        }

        $result['low_stock'] = true;

        if ($rule->alerts_enabled) {
            event(new InventoryLowStockDetected($item, $currentStock, $rule));
            $rule->update(['last_alerted_at' => now()]);
        }

        if (! $allowShoppingListAdd || ! $rule->auto_add_to_shopping_list || $rule->default_shopping_list_id === null) {
            return $result;
        }

        $list = ShoppingList::query()
            ->whereKey($rule->default_shopping_list_id)
            ->where('household_id', $item->household_id)
            ->first();

        if ($list === null) {
            return $result;
        }

        $result['list_name'] = $list->name;

        $pending = ListItem::query()
            ->where('list_id', $list->id)
            ->where('inventory_item_id', $item->id)
            ->where('is_checked', false)
            ->first();

        if ($pending !== null) {
            $result['list_item_id'] = $pending->id;

            return $result;
        }

        $userId = $actor !== null ? $actor->id : ($item->created_by ?? $list->created_by);
        if ($userId === '') {
            return $result;
        }

        $created = $this->addListItem->execute($list, [
            'inventory_item_id' => $item->id,
            'custom_name' => $item->name,
            'quantity' => $rule->target_quantity ?? 1,
            'unit' => __('inventory.units.'.$item->unit->value),
        ], $userId);

        $result['added_to_list'] = true;
        $result['list_item_id'] = $created->id;
        $result['list_name'] = $list->name;

        return $result;
    }
}
