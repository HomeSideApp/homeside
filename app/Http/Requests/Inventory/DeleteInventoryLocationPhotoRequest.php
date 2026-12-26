<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;

final class DeleteInventoryLocationPhotoRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        $location = $this->routeModel('location', InventoryLocation::class);

        return $location !== null && $location->household_id === $household->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
