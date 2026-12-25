<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UpdateRestockRuleRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteItem($household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'min_quantity' => ['required', 'numeric', 'min:0'],
            'target_quantity' => ['nullable', 'numeric', 'min:0'],
            'warning_threshold' => ['nullable', 'numeric', 'min:0'],
            'default_shopping_list_id' => ['nullable', 'uuid', Rule::exists('shopping_lists', 'id')->where('household_id', $this->householdId())->whereNull('deleted_at')],
            'alerts_enabled' => ['sometimes', 'boolean'],
            'auto_add_to_shopping_list' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
