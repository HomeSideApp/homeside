<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class MoveInventoryItemRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $householdId = $this->householdId();

        return [
            'location_id' => ['required', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)],
            'from_location_id' => ['nullable', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['uuid'],
            'unit_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
