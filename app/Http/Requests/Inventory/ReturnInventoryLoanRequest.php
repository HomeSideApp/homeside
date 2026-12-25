<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryLoan;
use App\Models\User;

final class ReturnInventoryLoanRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('loan', InventoryLoan::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'return_quantity' => ['nullable', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
