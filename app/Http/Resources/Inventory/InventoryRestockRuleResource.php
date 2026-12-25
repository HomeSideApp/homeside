<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryRestockRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryRestockRule */
final class InventoryRestockRuleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'min_quantity' => $this->min_quantity,
            'target_quantity' => $this->target_quantity,
            'warning_threshold' => $this->warning_threshold,
            'default_shopping_list_id' => $this->default_shopping_list_id,
            'default_shopping_list' => $this->whenLoaded('defaultShoppingList', fn (): ?array => $this->defaultShoppingList === null ? null : [
                'id' => $this->defaultShoppingList->id,
                'name' => $this->defaultShoppingList->name,
                'household_id' => $this->defaultShoppingList->household_id,
            ]),
            'alerts_enabled' => $this->alerts_enabled,
            'auto_add_to_shopping_list' => $this->auto_add_to_shopping_list,
            'last_alerted_at' => $this->last_alerted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
