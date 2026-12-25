<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryRelationType;
use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class CreateInventoryRelationRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'related_item_id' => ['required', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $this->householdId())],
            'type' => ['required', Rule::enum(InventoryRelationType::class)],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'replacement_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
