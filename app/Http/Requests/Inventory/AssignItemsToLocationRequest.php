<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use Illuminate\Validation\Rule;

final class AssignItemsToLocationRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        $location = $this->routeModel('location', InventoryLocation::class);
        if ($location !== null) {
            return $location->household_id === $household->id;
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $householdId = $this->householdId();
        $locationRules = $this->routeModel('location', InventoryLocation::class) !== null
            ? ['sometimes', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)]
            : ['required', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)];

        return [
            'location_id' => $locationRules,
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $householdId)],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.id' => ['sometimes', 'uuid'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
