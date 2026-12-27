<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryCategory */
final class InventoryCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $itemsCount = $this->resource->getAttribute('items_count');
        if (! is_numeric($itemsCount)) {
            $itemsCount = $this->resource->relationLoaded('items') ? $this->items->count() : $this->items()->count();
        }

        return [
            'id' => $this->id,
            'translation_key' => $this->translation_key,
            'name' => $this->localizedName(),
            'slug' => $this->slug,
            'icon' => $this->icon,
            'color' => $this->color,
            'kind' => $this->kind->value,
            'kind_label' => __('inventory.category_kinds.'.$this->kind->value),
            'suggested_blocks' => $this->suggested_blocks,
            'sort_order' => $this->sort_order,
            'items_count' => (int) $itemsCount,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
