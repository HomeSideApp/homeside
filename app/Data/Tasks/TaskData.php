<?php

namespace App\Data\Tasks;

use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskDocumentKind;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class TaskData
{
    /**
     * @param  list<int>|null  $recurrenceWeekdays
     * @param  list<string>  $rotationMemberIds
     * @param  list<TaskChecklistStepData>  $checklistSteps
     * @param  list<TaskMaterialData>  $materials
     * @param  list<TaskDocumentData>  $documents
     * @param  list<string>  $removeDocumentIds
     * @param  list<TaskReminderRuleData>  $reminderRules
     * @param  array<string, mixed>|null  $newProfessionalContact
     * @param  list<string>  $providedKeys
     */
    public function __construct(
        public string $title,
        public TaskKind $kind,
        public ?TaskRoutineMode $routineMode,
        public ?string $description,
        public ?TaskCategory $category,
        public TaskPriority $priority,
        public TaskState $state,
        public ?Carbon $dueDate,
        public ?string $dueTime,
        public ?string $assignedMemberId,
        public ?int $estimatedMinutes,
        public TaskExecutionMode $executionMode,
        public ?TaskRecurrenceMode $recurrenceMode,
        public ?RecurrenceFrequency $recurrenceFrequency,
        public ?int $recurrenceInterval,
        public ?Carbon $recurrenceStartsAt,
        public ?array $recurrenceWeekdays,
        public ?Carbon $recurrenceEndsAt,
        public ?string $inventoryItemId,
        public ?string $locationId,
        public ?TaskMaintenanceType $maintenanceType,
        public ?string $expectedMeasurementLabel,
        public ?string $expectedMeasurementValue,
        public ?string $expectedMeasurementUnit,
        public bool $measurementMandatory,
        public ?string $incidentId,
        public ?string $professionalContactId,
        public ?Carbon $appointmentAt,
        public ?int $budgetMinor,
        public ?int $materialCostMinor,
        public ?string $currency,
        public ?string $templateId,
        public ?TaskEconomyLinkData $economyLink,
        public bool $clearEconomicLink,
        public bool $hasRotation,
        public array $rotationMemberIds,
        public bool $hasChecklistSteps,
        public array $checklistSteps,
        public bool $hasMaterials,
        public array $materials,
        public bool $hasDocuments,
        public array $documents,
        public bool $hasRemoveDocumentIds,
        public array $removeDocumentIds,
        public bool $hasReminderRules,
        public array $reminderRules,
        public bool $saveAsTemplate,
        public ?string $templateName,
        public ?string $templateDescription,
        public ?string $templateSuggestedFrequency,
        public ?array $newProfessionalContact,
        public array $providedKeys = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $recurrence = is_array($data['recurrence'] ?? null) ? $data['recurrence'] : [];
        $pick = static function (string $key, mixed $default = null) use ($data, $recurrence): mixed {
            if (in_array($key, ['mode', 'frequency', 'interval', 'starts_at', 'weekdays', 'ends_at'], true)) {
                if (array_key_exists($key, $recurrence) && $recurrence[$key] !== null && $recurrence[$key] !== '') {
                    return $recurrence[$key];
                }
            }
            $flat = match ($key) {
                'mode' => 'recurrence_mode',
                'frequency' => 'recurrence_frequency',
                'interval' => 'recurrence_interval',
                'starts_at' => 'recurrence_starts_at',
                'weekdays' => 'recurrence_weekdays',
                'ends_at' => 'recurrence_ends_at',
                default => $key,
            };

            return array_key_exists($flat, $data) ? $data[$flat] : $default;
        };

        $provided = array_keys($data);
        if (array_key_exists('recurrence', $data)) {
            foreach (['recurrence_mode', 'recurrence_frequency', 'recurrence_interval', 'recurrence_starts_at', 'recurrence_weekdays', 'recurrence_ends_at'] as $key) {
                if (! in_array($key, $provided, true)) {
                    $provided[] = $key;
                }
            }
        }

        $rotationData = $data['rotation'] ?? null;
        $hasRotation = array_key_exists('rotation', $data) || array_key_exists('rotation_member_ids', $data);
        $rotationIds = [];
        if (is_array($rotationData)) {
            $source = $rotationData['member_ids'] ?? $rotationData['members'] ?? $rotationData;
        } else {
            $source = $data['rotation_member_ids'] ?? [];
        }
        foreach ((array) $source as $memberId) {
            if (is_array($memberId)) {
                $memberId = $memberId['household_member_id'] ?? $memberId['member_id'] ?? null;
            }
            if (is_string($memberId) && $memberId !== '') {
                $rotationIds[] = $memberId;
            }
        }
        $rotationIds = array_values(array_unique($rotationIds));

        $checklistSource = $data['checklist_steps'] ?? null;
        if ($checklistSource === null && is_array($data['checklist'] ?? null)) {
            $checklistSource = $data['checklist']['steps'] ?? null;
        }
        $hasChecklistSteps = array_key_exists('checklist_steps', $data)
            || array_key_exists('checklist', $data);
        $checklistSteps = [];
        foreach ((array) ($checklistSource ?? []) as $index => $step) {
            if (is_array($step)) {
                $checklistSteps[] = TaskChecklistStepData::fromArray($step, $index);
            }
        }

        $hasMaterials = array_key_exists('materials', $data);
        $materials = [];
        foreach ((array) ($data['materials'] ?? []) as $index => $material) {
            if (is_array($material)) {
                $materials[] = TaskMaterialData::fromArray($material, $index);
            }
        }

        $hasDocuments = array_key_exists('documents', $data)
            || array_key_exists('linked_documents', $data)
            || array_key_exists('document_meta', $data);
        $documents = [];
        $documentMeta = is_array($data['document_meta'] ?? null) ? $data['document_meta'] : [];
        $hasRemoveDocumentIds = array_key_exists('remove_document_ids', $data);
        $removeDocumentIds = [];
        foreach ((array) ($data['remove_document_ids'] ?? []) as $documentId) {
            if (is_string($documentId) && $documentId !== '') {
                $removeDocumentIds[] = $documentId;
            }
        }
        foreach ((array) ($data['documents'] ?? []) as $index => $document) {
            if ($document instanceof UploadedFile) {
                $meta = is_array($documentMeta[$index] ?? null) ? $documentMeta[$index] : [];
                $documents[] = TaskDocumentData::upload(
                    $document,
                    isset($meta['kind']) && is_string($meta['kind']) && $meta['kind'] !== ''
                        ? TaskDocumentKind::from($meta['kind'])
                        : TaskDocumentKind::Other,
                    isset($meta['title']) ? (string) $meta['title'] : null,
                );
            } elseif (is_array($document)) {
                $parsed = TaskDocumentData::fromArray($document);
                if ($parsed !== null) {
                    $documents[] = $parsed;
                }
            }
        }
        foreach ((array) ($data['linked_documents'] ?? []) as $linked) {
            if (is_array($linked)) {
                $parsed = TaskDocumentData::fromArray($linked);
                if ($parsed !== null) {
                    $documents[] = $parsed;
                }
            }
        }

        $hasReminderRules = array_key_exists('reminder_rules', $data);
        $reminderRules = [];
        foreach ((array) ($data['reminder_rules'] ?? []) as $rule) {
            if (is_array($rule)) {
                $reminderRules[] = TaskReminderRuleData::fromArray($rule);
            }
        }

        $dueTime = $pick('due_time');
        if (is_string($dueTime) && trim($dueTime) !== '') {
            $dueTime = trim($dueTime);
            if (strlen($dueTime) === 5) {
                $dueTime .= ':00';
            }
        } else {
            $dueTime = null;
        }

        $weekdays = $pick('weekdays');
        $normalizedWeekdays = null;
        if (is_array($weekdays)) {
            $normalizedWeekdays = array_values(array_unique(array_map('intval', $weekdays)));
        }

        $newProfessionalContact = is_array($data['new_professional_contact'] ?? null)
            ? $data['new_professional_contact']
            : null;

        $economicLink = TaskEconomyLinkData::fromArray([
            'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
            'new_expense' => $data['new_expense'] ?? null,
        ]);

        $recurrenceModeValue = $pick('mode');
        $frequencyValue = $pick('frequency');
        $intervalValue = $pick('interval');
        $startsValue = $pick('starts_at');
        $endsValue = $pick('ends_at');

        return new self(
            title: trim((string) ($data['title'] ?? '')),
            kind: isset($data['kind']) && is_string($data['kind']) && $data['kind'] !== ''
                ? TaskKind::from($data['kind'])
                : TaskKind::Task,
            routineMode: isset($data['routine_mode']) && is_string($data['routine_mode']) && $data['routine_mode'] !== ''
                ? TaskRoutineMode::from($data['routine_mode'])
                : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            category: isset($data['category']) && is_string($data['category']) && $data['category'] !== ''
                ? TaskCategory::from($data['category'])
                : null,
            priority: isset($data['priority']) && is_string($data['priority']) && $data['priority'] !== ''
                ? TaskPriority::from($data['priority'])
                : TaskPriority::Normal,
            state: isset($data['state']) && is_string($data['state']) && $data['state'] !== ''
                ? TaskState::from($data['state'])
                : TaskState::Pending,
            dueDate: isset($data['due_date']) && $data['due_date'] !== '' ? Carbon::parse((string) $data['due_date'])->startOfDay() : null,
            dueTime: $dueTime,
            assignedMemberId: isset($data['assigned_member_id']) && $data['assigned_member_id'] !== '' ? (string) $data['assigned_member_id'] : null,
            estimatedMinutes: isset($data['estimated_minutes']) && $data['estimated_minutes'] !== '' ? (int) $data['estimated_minutes'] : null,
            executionMode: isset($data['execution_mode']) && is_string($data['execution_mode']) && $data['execution_mode'] !== ''
                ? TaskExecutionMode::from($data['execution_mode'])
                : TaskExecutionMode::Sequential,
            recurrenceMode: is_string($recurrenceModeValue) && $recurrenceModeValue !== '' ? TaskRecurrenceMode::from($recurrenceModeValue) : null,
            recurrenceFrequency: is_string($frequencyValue) && $frequencyValue !== '' ? RecurrenceFrequency::from($frequencyValue) : null,
            recurrenceInterval: $intervalValue !== null && $intervalValue !== '' ? (int) $intervalValue : null,
            recurrenceStartsAt: $startsValue !== null && $startsValue !== '' ? Carbon::parse((string) $startsValue)->startOfDay() : null,
            recurrenceWeekdays: $normalizedWeekdays,
            recurrenceEndsAt: $endsValue !== null && $endsValue !== '' ? Carbon::parse((string) $endsValue)->startOfDay() : null,
            inventoryItemId: isset($data['inventory_item_id']) && $data['inventory_item_id'] !== '' ? (string) $data['inventory_item_id'] : null,
            locationId: isset($data['location_id']) && $data['location_id'] !== '' ? (string) $data['location_id'] : null,
            maintenanceType: isset($data['maintenance_type']) && is_string($data['maintenance_type']) && $data['maintenance_type'] !== ''
                ? TaskMaintenanceType::from($data['maintenance_type'])
                : null,
            expectedMeasurementLabel: isset($data['expected_measurement_label']) ? (string) $data['expected_measurement_label'] : null,
            expectedMeasurementValue: isset($data['expected_measurement_value']) ? (string) $data['expected_measurement_value'] : null,
            expectedMeasurementUnit: isset($data['expected_measurement_unit']) ? (string) $data['expected_measurement_unit'] : null,
            measurementMandatory: (bool) ($data['measurement_mandatory'] ?? false),
            incidentId: isset($data['incident_id']) && $data['incident_id'] !== '' ? (string) $data['incident_id'] : null,
            professionalContactId: isset($data['professional_contact_id']) && $data['professional_contact_id'] !== '' ? (string) $data['professional_contact_id'] : null,
            appointmentAt: isset($data['appointment_at']) && $data['appointment_at'] !== '' ? Carbon::parse((string) $data['appointment_at']) : null,
            budgetMinor: isset($data['budget_minor']) && $data['budget_minor'] !== '' ? (int) $data['budget_minor'] : null,
            materialCostMinor: isset($data['material_cost_minor']) && $data['material_cost_minor'] !== '' ? (int) $data['material_cost_minor'] : null,
            currency: isset($data['currency']) && $data['currency'] !== '' ? strtoupper((string) $data['currency']) : null,
            templateId: isset($data['template_id']) && $data['template_id'] !== '' ? (string) $data['template_id'] : null,
            economyLink: $economicLink,
            clearEconomicLink: array_key_exists('economic_transaction_id', $data)
                && blank($data['economic_transaction_id'])
                && blank($data['new_expense'] ?? null),
            hasRotation: $hasRotation,
            rotationMemberIds: $rotationIds,
            hasChecklistSteps: $hasChecklistSteps,
            checklistSteps: $checklistSteps,
            hasMaterials: $hasMaterials,
            materials: $materials,
            hasDocuments: $hasDocuments,
            documents: $documents,
            hasRemoveDocumentIds: $hasRemoveDocumentIds,
            removeDocumentIds: $removeDocumentIds,
            hasReminderRules: $hasReminderRules,
            reminderRules: $reminderRules,
            saveAsTemplate: (bool) ($data['save_as_template'] ?? false),
            templateName: isset($data['template_name']) ? (string) $data['template_name'] : null,
            templateDescription: isset($data['template_description']) ? (string) $data['template_description'] : null,
            templateSuggestedFrequency: isset($data['template_suggested_frequency']) ? (string) $data['template_suggested_frequency'] : null,
            newProfessionalContact: $newProfessionalContact,
            providedKeys: $provided,
        );
    }

    public function has(string $key): bool
    {
        return in_array($key, $this->providedKeys, true);
    }
}
