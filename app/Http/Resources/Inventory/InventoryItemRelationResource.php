<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryItemRelation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryItemRelation */
final class InventoryItemRelationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $related = $this->relationLoaded('relatedItem') ? $this->relatedItem : null;

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'related_item_id' => $this->related_item_id,
            'type' => $this->type->value,
            'type_label' => __('inventory.relation_types.'.$this->type->value),
            'quantity' => $this->quantity,
            'replacement_interval_days' => $this->replacement_interval_days,
            'notes' => $this->notes,
            'related_item' => $related === null ? null : (new InventoryItemResource($related))->resolve($request),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
