<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Inventory\Concerns\ValidatesInventoryItem;
use App\Models\Household;
use App\Models\User;

final class UpdateInventoryItemRequest extends InventoryRequest
{
    use ValidatesInventoryItem;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->itemRules();
    }
}
