<?php

namespace App\Http\Resources\Inventory;

use App\Http\Resources\Inventory\Concerns\BuildsInventoryUrls;
use App\Models\InventoryItemUnit;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryItemUnit */
final class InventoryItemUnitResource extends JsonResource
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
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn (): ?array => $this->location === null ? null : [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'type' => $this->location->type->value,
            ]),
            'qr_code' => $this->qr_code,
            'qr_payload' => app(QrCodeGenerator::class)->itemPayload($this->qr_code),
            'qr_url' => $householdId !== null ? $this->inventoryUrl($request, 'households.inventory.units.qr', [
                'household' => $householdId,
                'unit' => $this->id,
            ], 'households/'.$householdId.'/inventory/units/'.$this->id.'/qr') : null,
            'serial_number' => $this->serial_number,
            'condition' => $this->condition?->value,
            'condition_label' => $this->condition !== null ? __('inventory.conditions.'.$this->condition->value) : null,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
