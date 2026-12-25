<?php

namespace App\Http\Requests\Inventory;

use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\Household;
use App\Models\InventoryMaintenanceTask;
use App\Models\User;
use Illuminate\Validation\Rule;

final class UpdateInventoryMaintenanceTaskRequest extends InventoryRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeNestedResource('task', InventoryMaintenanceTask::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['required', Rule::enum(InventoryMaintenanceFrequency::class)],
            'interval_value' => ['nullable', 'integer', 'min:1', 'max:3650', 'required_if:frequency,custom'],
            'interval_unit' => ['nullable', Rule::enum(InventoryIntervalUnit::class), 'required_if:frequency,custom'],
            'next_due_at' => ['nullable', 'date'],
            'responsible_member_id' => ['nullable', 'uuid', Rule::exists('household_members', 'id')->where('household_id', $this->householdId())],
            'reminder_days_before' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return __('inventory.attributes');
    }
}
