<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryIncidentImpact;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UpdateInventoryIncidentRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('incident', InventoryIncident::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
            'impact' => ['required', Rule::enum(InventoryIncidentImpact::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'cost_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'economic_transaction_id' => ['nullable', 'uuid'],
            'new_expense' => ['nullable', 'array'],
            'new_expense.title' => ['required_with:new_expense', 'nullable', 'string', 'max:255'],
            'new_expense.amount' => ['nullable', 'numeric', 'min:0.01'],
            'new_expense.amount_minor' => ['nullable', 'integer', 'min:1'],
            'new_expense.currency' => ['nullable', 'string', 'size:3'],
            'new_expense.occurred_at' => ['nullable', 'date'],
            'new_expense.category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'new_expense.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
