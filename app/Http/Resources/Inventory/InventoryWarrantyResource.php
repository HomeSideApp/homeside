<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryWarranty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin InventoryWarranty */
final class InventoryWarrantyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $today = Carbon::today();
        $status = 'active';
        $daysUntilExpiry = null;
        if (! $this->is_active) {
            $status = 'inactive';
        } elseif ($this->expires_at !== null) {
            $daysUntilExpiry = (int) $today->diffInDays($this->expires_at, false);
            if ($this->expires_at->lt($today)) {
                $status = 'expired';
            } elseif ($daysUntilExpiry <= (int) $this->reminder_days_before) {
                $status = 'expiring_soon';
            }
        }

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'name' => $this->name,
            'provider' => $this->provider,
            'starts_at' => $this->starts_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'coverage_terms' => $this->coverage_terms,
            'reminder_days_before' => $this->reminder_days_before,
            'is_active' => $this->is_active,
            'document_id' => $this->document_id,
            'document' => $this->whenLoaded('document', fn (): ?array => $this->document === null ? null : [
                'id' => $this->document->id,
                'title' => $this->document->title,
                'kind' => $this->document->kind->value,
            ]),
            'status' => $status,
            'status_label' => __('inventory.warranty_statuses.'.$status),
            'is_expired' => $status === 'expired',
            'is_expiring_soon' => $status === 'expiring_soon',
            'days_until_expiry' => $daysUntilExpiry,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
