<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryWarranty;
use App\Models\User;

final class UpdateInventoryWarrantyRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('warranty', InventoryWarranty::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'coverage_terms' => ['nullable', 'string', 'max:5000'],
            'reminder_days_before' => ['sometimes', 'integer', 'min:0', 'max:3650'],
            'is_active' => ['sometimes', 'boolean'],
            'document_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
