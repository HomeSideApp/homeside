<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryItemLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryItemLocation */
final class InventoryItemLocationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'location_id' => $this->location_id,
            'quantity' => $this->quantity,
            'notes' => $this->notes,
            'location' => $this->whenLoaded('location', fn (): array => [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'type' => $this->location->type->value,
                'path' => $this->location->path,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
