<?php

namespace App\Http\Requests\Tasks\Concerns;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskDocumentKind;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskRescheduleScope;
use App\Enums\Tasks\TaskResult;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesTaskPayload
{
    /** @return array<string, mixed> */
    protected function taskRules(): array
    {
        $householdId = $this->householdId();
        $memberExists = Rule::exists('household_members', 'id')->where('household_id', $householdId);
        $itemExists = Rule::exists('inventory_items', 'id')->where('household_id', $householdId);
        $locationExists = Rule::exists('inventory_locations', 'id')->where('household_id', $householdId);
        $incidentExists = Rule::exists('incidents', 'id')->where('household_id', $householdId);

        return array_merge([
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['sometimes', Rule::enum(TaskKind::class)],
            'routine_mode' => ['nullable', Rule::enum(TaskRoutineMode::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', Rule::enum(TaskCategory::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'state' => ['sometimes', Rule::enum(TaskState::class)],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'assigned_member_id' => ['nullable', 'uuid', $memberExists],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'execution_mode' => ['sometimes', Rule::enum(TaskExecutionMode::class)],

            'recurrence' => ['nullable', 'array'],
            'recurrence.mode' => ['nullable', Rule::enum(TaskRecurrenceMode::class)],
            'recurrence.frequency' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'recurrence.interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'recurrence.starts_at' => ['nullable', 'date'],
            'recurrence.weekdays' => ['nullable', 'array', 'max:7'],
            'recurrence.weekdays.*' => ['integer', 'min:1', 'max:7'],
            'recurrence.ends_at' => ['nullable', 'date'],
            'recurrence_mode' => ['nullable', Rule::enum(TaskRecurrenceMode::class)],
            'recurrence_frequency' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'recurrence_starts_at' => ['nullable', 'date'],
            'recurrence_weekdays' => ['nullable', 'array', 'max:7'],
            'recurrence_weekdays.*' => ['integer', 'min:1', 'max:7'],
            'recurrence_ends_at' => ['nullable', 'date'],

            'rotation' => ['nullable', 'array'],
            'rotation.member_ids' => ['nullable', 'array', 'max:50'],
            'rotation.member_ids.*' => ['uuid', $memberExists],
            'rotation_member_ids' => ['nullable', 'array', 'max:50'],
            'rotation_member_ids.*' => ['uuid', $memberExists],

            'checklist' => ['nullable', 'array'],
            'checklist.steps' => ['nullable', 'array', 'max:100'],
            'checklist.steps.*.title' => ['required', 'string', 'max:255'],
            'checklist_steps' => ['nullable', 'array', 'max:100'],
            'checklist_steps.*.id' => ['nullable', 'uuid'],
            'checklist_steps.*.title' => ['required', 'string', 'max:255'],
            'checklist_steps.*.instructions' => ['nullable', 'string', 'max:2000'],
            'checklist_steps.*.assigned_member_id' => ['nullable', 'uuid', $memberExists],
            'checklist_steps.*.estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'checklist_steps.*.is_required' => ['sometimes', 'boolean'],
            'checklist_steps.*.position' => ['nullable', 'integer', 'min:0', 'max:1000'],

            'inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'location_id' => ['nullable', 'uuid', $locationExists],
            'maintenance_type' => ['nullable', Rule::enum(TaskMaintenanceType::class)],
            'expected_measurement_label' => ['nullable', 'string', 'max:255'],
            'expected_measurement_value' => ['nullable', 'string', 'max:255'],
            'expected_measurement_unit' => ['nullable', 'string', 'max:50'],
            'measurement_mandatory' => ['sometimes', 'boolean'],
            'incident_id' => ['nullable', 'uuid', $incidentExists],

            'materials' => ['nullable', 'array', 'max:100'],
            'materials.*.id' => ['nullable', 'uuid'],
            'materials.*.inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'materials.*.name' => ['nullable', 'string', 'max:255'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'materials.*.unit' => ['nullable', 'string', 'max:50'],
            'materials.*.cost_minor' => ['nullable', 'integer', 'min:0'],
            'materials.*.currency' => ['nullable', 'string', 'size:3'],
            'materials.*.position' => ['nullable', 'integer', 'min:0', 'max:1000'],

            'professional_contact_id' => ['nullable', 'uuid', Rule::exists('contacts', 'id')],
            'appointment_at' => ['nullable', 'date'],
            'new_professional_contact' => ['nullable', 'array'],
            'new_professional_contact.display_name' => ['required_with:new_professional_contact', 'nullable', 'string', 'max:255'],
            'new_professional_contact.type' => ['nullable', 'string', 'max:50'],
            'new_professional_contact.email' => ['nullable', 'email', 'max:255'],
            'new_professional_contact.phone' => ['nullable', 'string', 'max:50'],
            'new_professional_contact.notes' => ['nullable', 'string', 'max:1000'],

            'budget_minor' => ['nullable', 'integer', 'min:0'],
            'material_cost_minor' => ['nullable', 'integer', 'min:0'],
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

            'documents' => ['nullable', 'array', 'max:20'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'document_meta' => ['nullable', 'array'],
            'document_meta.*.kind' => ['nullable', Rule::enum(TaskDocumentKind::class)],
            'document_meta.*.title' => ['nullable', 'string', 'max:255'],
            'linked_documents' => ['nullable', 'array', 'max:20'],
            'linked_documents.*.linked_document_type' => ['required', 'string', 'in:economic_document,economic_transaction_attachment,App\\Models\\EconomicDocument,App\\Models\\EconomicTransactionAttachment'],
            'linked_documents.*.linked_document_id' => ['required', 'uuid'],
            'linked_documents.*.kind' => ['nullable', Rule::enum(TaskDocumentKind::class)],
            'linked_documents.*.title' => ['nullable', 'string', 'max:255'],
            'remove_document_ids' => ['nullable', 'array', 'max:100'],
            'remove_document_ids.*' => ['uuid'],

            'reminder_rules' => ['nullable', 'array', 'max:20'],
            'reminder_rules.*.id' => ['nullable', 'uuid'],
            'reminder_rules.*.offset_minutes' => ['nullable', 'integer', Rule::in([15, 60, 1440, 4320])],
            'reminder_rules.*.remind_at' => ['nullable', 'date'],
            'reminder_rules.*.is_active' => ['sometimes', 'boolean'],
            'reminder_rules.*.recipient_member_ids' => ['nullable', 'array', 'max:50'],
            'reminder_rules.*.recipient_member_ids.*' => ['uuid', $memberExists],
            'reminder_rules.*.recipients' => ['nullable', 'array', 'max:50'],
            'reminder_rules.*.recipients.*' => ['uuid', $memberExists],

            'save_as_template' => ['sometimes', 'boolean'],
            'template_name' => ['nullable', 'string', 'max:255'],
            'template_description' => ['nullable', 'string', 'max:5000'],
            'template_suggested_frequency' => ['nullable', 'string', 'max:120'],
        ]);
    }

    protected function validateTaskPayload(Validator $validator): void
    {
        if ($this->filled('economic_transaction_id') && $this->filled('new_expense')) {
            $validator->errors()->add('economic_transaction_id', 'Link an existing expense or create a new one, not both.');
        }
        if (is_array($this->input('new_expense'))
            && blank($this->input('new_expense.amount'))
            && blank($this->input('new_expense.amount_minor'))) {
            $validator->errors()->add('new_expense.amount', 'The expense amount is required.');
        }

        $materials = $this->input('materials');
        if (is_array($materials)) {
            foreach ($materials as $index => $material) {
                if (! is_array($material)) {
                    continue;
                }
                if (blank($material['name'] ?? null) && blank($material['inventory_item_id'] ?? null)) {
                    $validator->errors()->add('materials.'.$index.'.name', 'The material name or an inventory item is required.');
                }
            }
        }

        $rules = $this->input('reminder_rules');
        if (is_array($rules)) {
            foreach ($rules as $index => $rule) {
                if (! is_array($rule)) {
                    continue;
                }
                if (blank($rule['offset_minutes'] ?? null) && blank($rule['remind_at'] ?? null)) {
                    $validator->errors()->add('reminder_rules.'.$index, 'A reminder rule needs an offset or an exact date and time.');
                }
            }
        }
    }

    /** @return array<string, mixed> */
    protected function finalizeRules(): array
    {
        $householdId = $this->householdId();
        $memberExists = Rule::exists('household_members', 'id')->where('household_id', $householdId);
        $itemExists = Rule::exists('inventory_items', 'id')->where('household_id', $householdId);

        return [
            'occurrence_id' => ['nullable', 'uuid'],
            'completed_at' => ['nullable', 'date'],
            'completed_by_member_id' => ['nullable', 'uuid', $memberExists],
            'real_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'result' => ['required', Rule::enum(TaskResult::class)],
            'final_equipment_status' => ['nullable', 'string', 'max:100'],
            'measurements' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'real_cost_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'paid_by_member_id' => ['nullable', 'uuid', $memberExists],
            'economic_transaction_id' => ['nullable', 'uuid'],
            'new_expense' => ['nullable', 'array'],
            'new_expense.title' => ['required_with:new_expense', 'nullable', 'string', 'max:255'],
            'new_expense.amount' => ['nullable', 'numeric', 'min:0.01'],
            'new_expense.amount_minor' => ['nullable', 'integer', 'min:1'],
            'new_expense.currency' => ['nullable', 'string', 'size:3'],
            'new_expense.occurred_at' => ['nullable', 'date'],
            'new_expense.category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'new_expense.notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['nullable', 'array', 'max:100'],
            'materials.*.occurrence_material_id' => ['nullable', 'uuid'],
            'materials.*.task_material_id' => ['nullable', 'uuid'],
            'materials.*.inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'materials.*.name' => ['nullable', 'string', 'max:255'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'materials.*.unit' => ['nullable', 'string', 'max:50'],
            'materials.*.cost_minor' => ['nullable', 'integer', 'min:0'],
            'materials.*.currency' => ['nullable', 'string', 'size:3'],
            'documents' => ['nullable', 'array', 'max:20'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'document_meta' => ['nullable', 'array'],
            'document_meta.*.kind' => ['nullable', Rule::enum(TaskDocumentKind::class)],
            'document_meta.*.title' => ['nullable', 'string', 'max:255'],
            'linked_documents' => ['nullable', 'array', 'max:20'],
            'linked_documents.*.linked_document_type' => ['required', 'string', 'in:economic_document,economic_transaction_attachment,App\\Models\\EconomicDocument,App\\Models\\EconomicTransactionAttachment'],
            'linked_documents.*.linked_document_id' => ['required', 'uuid'],
            'linked_documents.*.kind' => ['nullable', Rule::enum(TaskDocumentKind::class)],
            'linked_documents.*.title' => ['nullable', 'string', 'max:255'],
            'create_follow_up' => ['sometimes', 'boolean'],
            'follow_up_due_date' => ['nullable', 'date'],
            'follow_up_title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, mixed> */
    protected function incidentRules(): array
    {
        $householdId = $this->householdId();
        $memberExists = Rule::exists('household_members', 'id')->where('household_id', $householdId);
        $itemExists = Rule::exists('inventory_items', 'id')->where('household_id', $householdId);
        $locationExists = Rule::exists('inventory_locations', 'id')->where('household_id', $householdId);

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'detected_on' => ['nullable', 'date'],
            'severity' => ['sometimes', Rule::enum(IncidentSeverity::class)],
            'operational_status' => ['sometimes', Rule::enum(IncidentOperationalStatus::class)],
            'inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'location_id' => ['nullable', 'uuid', $locationExists],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'create_corrective_task' => ['sometimes', 'boolean'],
            'corrective_task' => ['nullable', 'array'],
            'corrective_task.title' => ['nullable', 'string', 'max:255'],
            'corrective_task.description' => ['nullable', 'string', 'max:5000'],
            'corrective_task.priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'corrective_task.category' => ['nullable', Rule::enum(TaskCategory::class)],
            'corrective_task.maintenance_type' => ['nullable', Rule::enum(TaskMaintenanceType::class)],
            'corrective_task.due_date' => ['nullable', 'date'],
            'corrective_task.assigned_member_id' => ['nullable', 'uuid', $memberExists],
            'corrective_task.estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'history_note' => ['nullable', 'string', 'max:1000'],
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

    /** @return array<string, mixed> */
    protected function resolveIncidentRules(): array
    {
        $householdId = $this->householdId();

        return [
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
            'resolved_at' => ['nullable', 'date'],
            'cost_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'operational_status' => ['nullable', Rule::enum(IncidentOperationalStatus::class)],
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

    /** @return array<string, mixed> */
    protected function commentRules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, mixed> */
    protected function templateRules(): array
    {
        $householdId = $this->householdId();
        $itemExists = Rule::exists('inventory_items', 'id')->where('household_id', $householdId);
        $locationExists = Rule::exists('inventory_locations', 'id')->where('household_id', $householdId);

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', Rule::enum(TaskCategory::class)],
            'suggested_frequency' => ['nullable', 'string', 'max:120'],
            'recurrence_frequency' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.position' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'items.*.kind' => ['sometimes', Rule::enum(TaskKind::class)],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'items.*.category' => ['nullable', Rule::enum(TaskCategory::class)],
            'items.*.priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'items.*.maintenance_type' => ['nullable', Rule::enum(TaskMaintenanceType::class)],
            'items.*.estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'items.*.location_id' => ['nullable', 'uuid', $locationExists],
            'items.*.professional_contact_id' => ['nullable', 'uuid'],
            'items.*.steps' => ['nullable', 'array', 'max:50'],
            'items.*.steps.*' => ['string', 'max:255'],
        ];
    }

    /** @return array<string, mixed> */
    protected function templateOverrideRules(): array
    {
        $householdId = $this->householdId();
        $memberExists = Rule::exists('household_members', 'id')->where('household_id', $householdId);
        $itemExists = Rule::exists('inventory_items', 'id')->where('household_id', $householdId);
        $locationExists = Rule::exists('inventory_locations', 'id')->where('household_id', $householdId);

        return [
            'starts_at' => ['nullable', 'date'],
            'recurrence_frequency' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'assigned_member_id' => ['nullable', 'uuid', $memberExists],
            'location_id' => ['nullable', 'uuid', $locationExists],
            'professional_contact_id' => ['nullable', 'uuid'],
            'inventory_item_id' => ['nullable', 'uuid', $itemExists],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.id' => ['nullable', 'uuid'],
            'items.*.enabled' => ['sometimes', 'boolean'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'items.*.estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.assigned_member_id' => ['nullable', 'uuid', $memberExists],
            'items.*.location_id' => ['nullable', 'uuid', $locationExists],
            'items.*.professional_contact_id' => ['nullable', 'uuid'],
            'items.*.inventory_item_id' => ['nullable', 'uuid', $itemExists],
        ];
    }

    /** @return array<string, mixed> */
    protected function rescheduleRules(): array
    {
        return [
            'occurrence_id' => ['nullable', 'uuid'],
            'due_date' => ['required', 'date'],
            'due_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'scope' => ['required', Rule::enum(TaskRescheduleScope::class)],
        ];
    }

    /** @return array<string, mixed> */
    protected function reassignRules(): array
    {
        $householdId = $this->householdId();

        return [
            'assigned_member_id' => ['required', 'uuid', Rule::exists('household_members', 'id')->where('household_id', $householdId)],
        ];
    }
}
