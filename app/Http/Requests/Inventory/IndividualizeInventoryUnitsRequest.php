<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class IndividualizeInventoryUnitsRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'count' => ['required', 'integer', 'min:1', 'max:1000'],
            'serial_prefix' => ['nullable', 'string', 'max:60'],
            'location_id' => ['nullable', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $this->householdId())],
            'copy_documents' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
