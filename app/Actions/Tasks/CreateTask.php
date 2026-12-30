<?php

namespace App\Actions\Tasks;

use App\Actions\Contacts\QuickCreateHouseholdContact;
use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Data\Tasks\TaskData;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskState;
use App\Models\Contact;
use App\Models\Household;
use App\Models\Incident;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskNestedStateWriter;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a unified household task with all optional nested blocks in one transaction.
 */
final class CreateTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
        private readonly TaskNestedStateWriter $nested,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly QuickCreateHouseholdContact $quickContacts,
        private readonly SaveTaskAsTemplate $saveAsTemplate,
    ) {}

    public function execute(Household|string $household, TaskData $data, User $actor): Task
    {
        $householdModel = $this->guard->assertWrite($actor, $household);
        $this->validateReferences($householdModel, $data, $actor);

        return DB::transaction(function () use ($householdModel, $data, $actor): Task {
            $professionalContactId = $data->professionalContactId;
            if ($professionalContactId === null && $data->newProfessionalContact !== null) {
                $contact = $this->quickContacts->execute($householdModel, $actor, $data->newProfessionalContact);
                $professionalContactId = $contact->id;
            }

            $transactionId = $data->economyLink !== null
                ? $this->economyLinks->execute(
                    $householdModel,
                    $actor,
                    $data->economyLink->toInventoryLink(),
                    null,
                    $data->currency,
                    $data->title,
                )
                : null;

            $recurrenceFrequency = $data->recurrenceFrequency;
            $recurrenceMode = $recurrenceFrequency !== null
                ? ($data->recurrenceMode ?? TaskRecurrenceMode::FixedCalendar)
                : null;
            $recurrenceInterval = $recurrenceFrequency !== null
                ? max(1, (int) ($data->recurrenceInterval ?? 1))
                : null;
            $dueDate = $data->dueDate ?? $data->recurrenceStartsAt;
            $startsAt = $data->recurrenceStartsAt ?? $dueDate;
            $currency = $data->currency ?? $data->economyLink?->newExpense?->currency;

            $task = Task::query()->create([
                'household_id' => $householdModel->id,
                'kind' => $data->kind,
                'routine_mode' => $data->routineMode,
                'title' => $data->title,
                'description' => $data->description,
                'category' => $data->category,
                'priority' => $data->priority,
                'state' => $data->state,
                'due_date' => $dueDate?->toDateString(),
                'due_time' => $data->dueTime,
                'assigned_member_id' => $data->assignedMemberId,
                'estimated_minutes' => $data->estimatedMinutes,
                'execution_mode' => $data->executionMode,
                'recurrence_mode' => $recurrenceMode,
                'recurrence_frequency' => $recurrenceFrequency,
                'recurrence_interval' => $recurrenceInterval,
                'recurrence_starts_at' => $startsAt?->toDateString(),
                'recurrence_weekdays' => $recurrenceFrequency !== null ? $data->recurrenceWeekdays : null,
                'recurrence_ends_at' => $data->recurrenceEndsAt?->toDateString(),
                'inventory_item_id' => $data->inventoryItemId,
                'location_id' => $data->locationId,
                'maintenance_type' => $data->maintenanceType,
                'expected_measurement_label' => $data->expectedMeasurementLabel,
                'expected_measurement_value' => $data->expectedMeasurementValue,
                'expected_measurement_unit' => $data->expectedMeasurementUnit,
                'measurement_mandatory' => $data->measurementMandatory,
                'incident_id' => $data->incidentId,
                'professional_contact_id' => $professionalContactId,
                'appointment_at' => $data->appointmentAt,
                'budget_minor' => $data->budgetMinor,
                'material_cost_minor' => $data->materialCostMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId,
                'template_id' => $data->templateId,
                'paused_at' => $data->state === TaskState::Waiting ? Carbon::now() : null,
                'archived_at' => $data->state === TaskState::Archived ? Carbon::now() : null,
                'completed_at' => $data->state === TaskState::Completed ? Carbon::now() : null,
                'created_by_member_id' => $this->guard->member($actor, $householdModel)?->id,
            ]);

            if ($data->checklistSteps !== []) {
                $this->nested->writeChecklistSteps($task, $data->checklistSteps);
            }

            if ($data->hasRotation) {
                $this->nested->writeRotation($task, $data->rotationMemberIds);
            }

            if ($data->materials !== []) {
                $this->nested->writeMaterials($task, $data->materials, $householdModel, $currency);
            }

            if ($data->reminderRules !== []) {
                $this->nested->writeReminderRules($task, $data->reminderRules, $householdModel);
            }

            if ($data->documents !== []) {
                $this->nested->writeDocuments($task, $data->documents, $actor);
            }

            if ($data->incidentId !== null) {
                $incident = Incident::query()->whereKey($data->incidentId)->first();
                $incident?->tasks()->syncWithoutDetaching([$task->id]);
            }

            $this->occurrences->ensureInitialOccurrence($task->refresh());

            if ($data->saveAsTemplate) {
                $this->saveAsTemplate->execute(
                    $task->refresh(),
                    $actor,
                    $data->templateName,
                    $data->templateDescription,
                    $data->templateSuggestedFrequency,
                );
            }

            return $task->refresh()->load([
                'checklistSteps',
                'materials.inventoryItem',
                'rotation.members',
                'documents',
                'reminderRules.recipients',
                'occurrences.occurrenceSteps',
                'incidents',
            ]);
        });
    }

    private function validateReferences(Household $household, TaskData $data, User $actor): void
    {
        if ($data->title === '') {
            throw ValidationException::withMessages(['title' => 'The task name is required.']);
        }

        $this->guard->assertHouseholdMember($household, $data->assignedMemberId, 'assigned_member_id');

        if ($data->inventoryItemId !== null
            && ! InventoryItem::query()->where('household_id', $household->id)->whereKey($data->inventoryItemId)->exists()) {
            throw ValidationException::withMessages(['inventory_item_id' => 'The inventory item does not belong to this household.']);
        }

        if ($data->locationId !== null
            && ! InventoryLocation::query()->where('household_id', $household->id)->whereKey($data->locationId)->exists()) {
            throw ValidationException::withMessages(['location_id' => 'The location does not belong to this household.']);
        }

        if ($data->incidentId !== null
            && ! Incident::query()->where('household_id', $household->id)->whereKey($data->incidentId)->exists()) {
            throw ValidationException::withMessages(['incident_id' => 'The incident does not belong to this household.']);
        }

        if ($data->professionalContactId !== null
            && ! Contact::query()->visibleTo($actor)->whereKey($data->professionalContactId)->exists()) {
            throw ValidationException::withMessages(['professional_contact_id' => 'The professional contact is not available.']);
        }

        if ($data->economyLink !== null
            && $data->economyLink->economicTransactionId !== null
            && $data->economyLink->hasNewExpense()) {
            throw ValidationException::withMessages(['economic_transaction_id' => 'Link an existing expense or create a new one, not both.']);
        }
    }
}
