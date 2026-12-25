<?php

namespace App\Http\Resources\Inventory;

use App\Models\InventoryLoan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryLoan */
final class InventoryLoanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $remaining = $this->outstandingQuantity();
        $returned = $this->returned_at !== null;

        return [
            'id' => $this->id,
            'inventory_item_id' => $this->inventory_item_id,
            'item' => $this->whenLoaded('item', fn (): array => (new InventoryItemResource($this->item))->resolve($request)),
            'quantity' => $this->quantity,
            'contact_id' => $this->contact_id,
            'borrower_name' => $this->borrower_name,
            'contact' => $this->whenLoaded('contact', fn (): ?array => $this->contact === null ? null : [
                'id' => $this->contact->id,
                'display_name' => $this->contact->display_name,
            ]),
            'loaned_at' => $this->loaned_at->toISOString(),
            'expected_return_at' => $this->expected_return_at?->toISOString(),
            'returned_quantity' => $this->returned_quantity,
            'returned_at' => $this->returned_at?->toISOString(),
            'remaining_quantity' => $remaining,
            'status' => $returned ? 'returned' : 'active',
            'status_label' => __('inventory.loan_statuses.'.($returned ? 'returned' : 'active')),
            'is_active' => ! $returned,
            'is_overdue' => $this->isOverdue(),
            'is_partially_returned' => ! $returned && (float) $this->returned_quantity > 0,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', fn (): ?array => $this->creator === null ? null : [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
