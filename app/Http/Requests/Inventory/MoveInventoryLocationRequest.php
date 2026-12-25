<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use Illuminate\Validation\Rule;

final class MoveInventoryLocationRequest extends InventoryRequest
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
            'parent_id' => ['required', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $this->householdId())],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
