<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryMaintenanceLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryMaintenanceLog */
final class InventoryMaintenanceLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'maintenance_task_id' => $this->maintenance_task_id,
            'task' => $this->whenLoaded('task', fn (): ?array => $this->task === null ? null : [
                'id' => $this->task->id,
                'name' => $this->task->name,
                'frequency' => $this->task->frequency->value,
            ]),
            'completed_at' => $this->completed_at->toISOString(),
            'completed_by' => $this->completed_by,
            'completed_by_user' => $this->whenLoaded('completedByUser', fn (): ?array => $this->completedByUser === null ? null : [
                'id' => $this->completedByUser->id,
                'name' => $this->completedByUser->name,
            ]),
            'cost_minor' => $this->cost_minor,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'economic_transaction_id' => $this->economic_transaction_id,
            'economic_transaction' => $this->whenLoaded('economicTransaction', fn (): ?array => $this->economicTransaction === null ? null : [
                'id' => $this->economicTransaction->id,
                'title' => $this->economicTransaction->title,
                'amount_minor' => $this->economicTransaction->amount_minor,
                'currency' => $this->economicTransaction->currency,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
