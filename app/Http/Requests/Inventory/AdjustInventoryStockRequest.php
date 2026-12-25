<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\User;

final class AdjustInventoryStockRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', 'in:delta,set'],
            'quantity' => ['required', 'numeric'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
