<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryIncident;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryIncident */
final class InventoryIncidentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'title' => $this->title,
            'occurred_at' => $this->occurred_at->toISOString(),
            'impact' => $this->impact->value,
            'impact_label' => __('inventory.incident_impacts.'.$this->impact->value),
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => __('inventory.incident_statuses.'.$this->status->value),
            'is_open' => $this->status->value === 'open',
            'resolved_at' => $this->resolved_at?->toISOString(),
            'resolution_notes' => $this->resolution_notes,
            'cost_minor' => $this->cost_minor,
            'currency' => $this->currency,
            'economic_transaction_id' => $this->economic_transaction_id,
            'economic_transaction' => $this->whenLoaded('economicTransaction', fn (): ?array => $this->economicTransaction === null ? null : [
                'id' => $this->economicTransaction->id,
                'title' => $this->economicTransaction->title,
                'amount_minor' => $this->economicTransaction->amount_minor,
                'currency' => $this->economicTransaction->currency,
            ]),
            'reported_by' => $this->reported_by,
            'reporter' => $this->whenLoaded('reporter', fn (): ?array => $this->reporter === null ? null : [
                'id' => $this->reporter->id,
                'name' => $this->reporter->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
