<?php

namespace App\Http\Requests\Inventory\Concerns;

use App\Enums\Inventory\InventoryAcquisitionMethod;
use App\Enums\Inventory\InventoryConditionAtAcquisition;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryUnit;
use Illuminate\Validation\Rule;

trait ValidatesInventoryItem
{
    /** @return array<string, mixed> */
    protected function itemRules(): array
    {
        $householdId = $this->householdId();

        return array_merge([
            'category_id' => ['nullable', 'uuid', Rule::exists('inventory_categories', 'id')->where('household_id', $householdId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'quantity' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'unit' => ['sometimes', Rule::enum(InventoryUnit::class)],
            'condition' => ['sometimes', Rule::enum(InventoryItemCondition::class)],
            'owner_type' => ['sometimes', Rule::enum(InventoryOwnerType::class)],
            'owner_member_id' => ['nullable', 'uuid', Rule::exists('household_members', 'id')->where('household_id', $householdId)],
            'tags' => ['nullable', 'array', 'max:30'],
            'tags.*' => ['string', 'max:50'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'manufacturer_ref' => ['nullable', 'string', 'max:255'],
            'manufactured_at' => ['nullable', 'date'],
            'manufacturer_url' => ['nullable', 'string', 'max:255'],
            'specs' => ['nullable', 'array', 'max:50'],
            'specs.*.label' => ['required_with:specs', 'string', 'max:120'],
            'specs.*.value' => ['nullable', 'string', 'max:500'],
            'acquired_at' => ['nullable', 'date'],
            'purchase_price_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'acquisition_method' => ['nullable', Rule::enum(InventoryAcquisitionMethod::class)],
            'condition_at_acquisition' => ['nullable', Rule::enum(InventoryConditionAtAcquisition::class)],
            'economic_transaction_id' => ['nullable', 'uuid'],
            'installed_at' => ['nullable', 'date'],
            'commissioned_at' => ['nullable', 'date'],
            'installer_name' => ['nullable', 'string', 'max:255'],
            'installation_cost_minor' => ['nullable', 'integer', 'min:0'],
            'installation_economic_transaction_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'last_reviewed_at' => ['nullable', 'date'],
            'location_id' => ['nullable', 'uuid', Rule::exists('inventory_locations', 'id')->where('household_id', $householdId)],
        ], $this->newExpenseRules('new_expense'), $this->newExpenseRules('installation_new_expense'));
    }

    /** @return array<string, mixed> */
    protected function newExpenseRules(string $prefix): array
    {
        return [
            $prefix => ['nullable', 'array'],
            $prefix.'.title' => ['required_with:'.$prefix, 'nullable', 'string', 'max:255'],
            $prefix.'.amount' => ['nullable', 'numeric', 'min:0.01'],
            $prefix.'.amount_minor' => ['nullable', 'integer', 'min:1'],
            $prefix.'.currency' => ['nullable', 'string', 'size:3'],
            $prefix.'.occurred_at' => ['nullable', 'date'],
            $prefix.'.category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            $prefix.'.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
