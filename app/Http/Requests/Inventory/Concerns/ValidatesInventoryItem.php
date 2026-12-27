<?php

namespace App\Http\Requests\Inventory\Concerns;

use App\Enums\Inventory\InventoryAcquisitionMethod;
use App\Enums\Inventory\InventoryConditionAtAcquisition;
use App\Enums\Inventory\InventoryDocumentKind;
use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryRelationType;
use App\Enums\Inventory\InventoryUnit;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesInventoryItem
{
    /** @return array<string, mixed> */
    protected function itemRules(): array
    {
        $householdId = $this->householdId();

        return array_merge([
            'category_id' => ['nullable', 'uuid', Rule::exists('inventory_categories', 'id')],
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

    /**
     * Nested child payloads accepted on item creation (web form + API store).
     *
     * @return array<string, mixed>
     */
    protected function itemDetailsRules(): array
    {
        $householdId = $this->householdId();

        return [
            'warranties' => ['nullable', 'array', 'max:20'],
            'warranties.*.name' => ['required', 'string', 'max:255'],
            'warranties.*.provider' => ['nullable', 'string', 'max:255'],
            'warranties.*.starts_at' => ['nullable', 'date'],
            'warranties.*.expires_at' => ['nullable', 'date', 'after_or_equal:warranties.*.starts_at'],
            'warranties.*.coverage_terms' => ['nullable', 'string', 'max:2000'],
            'warranties.*.reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
            'warranties.*.is_active' => ['nullable', 'boolean'],
            'warranties.*.document_id' => ['nullable', 'uuid'],

            'maintenance_tasks' => ['nullable', 'array', 'max:20'],
            'maintenance_tasks.*.name' => ['required', 'string', 'max:255'],
            'maintenance_tasks.*.frequency' => ['required', Rule::enum(InventoryMaintenanceFrequency::class)],
            'maintenance_tasks.*.interval_value' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'maintenance_tasks.*.interval_unit' => ['nullable', Rule::enum(InventoryIntervalUnit::class)],
            'maintenance_tasks.*.next_due_at' => ['nullable', 'date'],
            'maintenance_tasks.*.responsible_member_id' => ['nullable', 'uuid', Rule::exists('household_members', 'id')->where('household_id', $householdId)],
            'maintenance_tasks.*.reminder_days_before' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'maintenance_tasks.*.notes' => ['nullable', 'string', 'max:5000'],
            'maintenance_tasks.*.is_active' => ['sometimes', 'boolean'],

            'restock_rule' => ['nullable', 'array'],
            'restock_rule.min_quantity' => ['required_with:restock_rule', 'nullable', 'numeric', 'min:0'],
            'restock_rule.target_quantity' => ['nullable', 'numeric', 'min:0'],
            'restock_rule.warning_threshold' => ['nullable', 'numeric', 'min:0'],
            'restock_rule.default_shopping_list_id' => ['nullable', 'uuid', Rule::exists('shopping_lists', 'id')->where('household_id', $householdId)->whereNull('deleted_at')],
            'restock_rule.alerts_enabled' => ['sometimes', 'boolean'],
            'restock_rule.auto_add_to_shopping_list' => ['sometimes', 'boolean'],

            'relations' => ['nullable', 'array', 'max:30'],
            'relations.*.related_item_id' => ['required', 'uuid', Rule::exists('inventory_items', 'id')->where('household_id', $householdId)],
            'relations.*.type' => ['required', Rule::enum(InventoryRelationType::class)],
            'relations.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'relations.*.replacement_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'relations.*.notes' => ['nullable', 'string', 'max:1000'],

            'linked_documents' => ['nullable', 'array', 'max:20'],
            'linked_documents.*.linked_document_type' => ['required', 'string', 'in:economic_document,economic_transaction_attachment'],
            'linked_documents.*.linked_document_id' => ['required', 'uuid'],
            'linked_documents.*.kind' => ['nullable', Rule::enum(InventoryDocumentKind::class)],
            'linked_documents.*.title' => ['nullable', 'string', 'max:255'],

            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'document_meta' => ['nullable', 'array'],
            'document_meta.*.kind' => ['nullable', Rule::enum(InventoryDocumentKind::class)],
            'document_meta.*.title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validate custom-frequency maintenance intervals per nested row.
     */
    protected function validateNestedMaintenanceIntervals(Validator $validator): void
    {
        $tasks = $this->input('maintenance_tasks');
        if (! is_array($tasks)) {
            return;
        }

        foreach ($tasks as $index => $task) {
            if (! is_array($task) || ($task['frequency'] ?? null) !== InventoryMaintenanceFrequency::Custom->value) {
                continue;
            }
            if (($task['interval_value'] ?? null) === null || (int) $task['interval_value'] < 1) {
                $validator->errors()->add(
                    'maintenance_tasks.'.$index.'.interval_value',
                    __('validation.required', ['attribute' => 'interval value']),
                );
            }
            if (($task['interval_unit'] ?? null) === null || $task['interval_unit'] === '') {
                $validator->errors()->add(
                    'maintenance_tasks.'.$index.'.interval_unit',
                    __('validation.required', ['attribute' => 'interval unit']),
                );
            }
        }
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
