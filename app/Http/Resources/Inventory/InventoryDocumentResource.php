<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\Inventory\Concerns\BuildsInventoryUrls;
use App\Models\InventoryDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryDocument */
final class InventoryDocumentResource extends JsonResource
{
    use BuildsInventoryUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->relationLoaded('item') ? $this->item : null;
        $householdId = $item?->household_id;

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'kind' => $this->kind->value,
            'kind_label' => __('inventory.document_kinds.'.$this->kind->value),
            'title' => $this->title,
            'disk' => $this->disk,
            'mime' => $this->mime,
            'size' => $this->size,
            'uploaded_by' => $this->uploaded_by,
            'uploader' => $this->whenLoaded('uploader', fn (): ?array => $this->uploader === null ? null : [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'file_url' => $householdId !== null ? $this->inventoryUrl($request, 'households.inventory.documents.file', [
                'household' => $householdId,
                'document' => $this->id,
            ], 'households/'.$householdId.'/inventory/documents/'.$this->id.'/file') : null,
            'linked_document_type' => $this->linked_document_type,
            'linked_document_id' => $this->linked_document_id,
            'is_linked' => $this->linked_document_id !== null,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
