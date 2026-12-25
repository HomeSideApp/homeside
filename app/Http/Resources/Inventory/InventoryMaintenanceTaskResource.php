<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryMaintenanceTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin InventoryMaintenanceTask */
final class InventoryMaintenanceTaskResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $daysUntilDue = $this->next_due_at !== null
            ? (int) Carbon::now()->diffInDays($this->next_due_at, false)
            : null;

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'name' => $this->name,
            'frequency' => $this->frequency->value,
            'frequency_label' => __('inventory.maintenance_frequencies.'.$this->frequency->value),
            'interval_value' => $this->interval_value,
            'interval_unit' => $this->interval_unit?->value,
            'next_due_at' => $this->next_due_at?->toISOString(),
            'responsible_member_id' => $this->responsible_member_id,
            'responsible_member' => $this->whenLoaded('responsibleMember', fn (): ?array => $this->responsibleMember === null ? null : [
                'id' => $this->responsibleMember->id,
                'user_id' => $this->responsibleMember->user_id,
                'name' => $this->responsibleMember->user?->name,
            ]),
            'reminder_days_before' => $this->reminder_days_before,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'last_completed_at' => $this->last_completed_at?->toISOString(),
            'is_overdue' => $this->is_active && $this->next_due_at !== null && $this->next_due_at->isPast(),
            'days_until_due' => $daysUntilDue,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
