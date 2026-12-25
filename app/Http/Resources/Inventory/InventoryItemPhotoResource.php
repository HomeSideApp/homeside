<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\Inventory\Concerns\BuildsInventoryUrls;
use App\Models\InventoryItemPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryItemPhoto */
final class InventoryItemPhotoResource extends JsonResource
{
    use BuildsInventoryUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->relationLoaded('item') ? $this->item : null;
        $householdId = $item?->household_id;
        $url = $householdId !== null ? $this->inventoryUrl($request, 'households.inventory.photos.file', [
            'household' => $householdId,
            'photo' => $this->id,
        ], 'households/'.$householdId.'/inventory/photos/'.$this->id.'/file') : null;

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'disk' => $this->disk,
            'path' => $this->path,
            'url' => $url,
            'is_primary' => $this->is_primary,
            'sort_order' => $this->sort_order,
            'uploaded_by' => $this->uploaded_by,
            'uploader' => $this->whenLoaded('uploader', fn (): ?array => $this->uploader === null ? null : [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
