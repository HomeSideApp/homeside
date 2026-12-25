<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryArchiveReason;
use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class ArchiveInventoryItemRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', Rule::enum(InventoryArchiveReason::class)],
            'replaced_by_item_id' => ['nullable', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $this->householdId())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
