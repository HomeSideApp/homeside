<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Validation\Rule;

final class CreateInventoryLoanRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        if ($this->routeModel('item', InventoryItem::class) !== null) {
            return $this->authorizeRouteItem($household);
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $itemRules = $this->routeModel('item', InventoryItem::class) !== null
            ? ['sometimes', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $this->householdId())]
            : ['required', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $this->householdId())];

        return [
            'inventory_item_id' => $itemRules,
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'contact_id' => ['nullable', 'uuid'],
            'borrower_name' => ['nullable', 'string', 'max:255'],
            'new_contact' => ['nullable', 'array'],
            'new_contact.name' => ['required_with:new_contact', 'nullable', 'string', 'max:255'],
            'new_contact.phone' => ['nullable', 'string', 'max:50'],
            'new_contact.email' => ['nullable', 'email', 'max:255'],
            'loaned_at' => ['nullable', 'date'],
            'expected_return_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
