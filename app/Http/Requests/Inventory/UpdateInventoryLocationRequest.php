<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UpdateInventoryLocationRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        $location = $this->routeModel('location', InventoryLocation::class);

        return $location !== null && $location->household_id === $household->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(InventoryLocationType::class)],
            'custom_type' => ['nullable', 'string', 'max:80', 'required_if:type,custom'],
            'description' => ['nullable', 'string', 'max:2000'],
            'capacity_slots' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'photo_path' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'last_reviewed_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
