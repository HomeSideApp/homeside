<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\User;

final class DeleteRestockRuleRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
