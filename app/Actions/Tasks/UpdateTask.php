<?php

namespace App\Actions\Tasks;

use App\Actions\Contacts\QuickCreateHouseholdContact;
use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Data\Tasks\TaskData;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Models\Contact;
use App\Models\Household;
use App\Models\Incident;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Models\User;
use App\Services\Tasks\TaskDocumentStorage;
use App\Services\Tasks\TaskNestedStateWriter;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates a unified task and replaces any nested blocks supplied in the payload.
 */
final class UpdateTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
        private readonly TaskNestedStateWriter $nested,
        private readonly TaskDocumentStorage $documentStorage,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly QuickCreateHouseholdContact $quickContacts,
    ) {}

    public function execute(Task $task, TaskData $data, User $actor): Task
    {
        $household = $this->guard->assertWrite($actor, $task->household_id);
        if ($task->household_id !== $household->id) {
            throw ValidationException::withMessages(['task' => 'The task does not belong to this household.']);
        }
        $this->validateReferences($household, $data, $actor);

        return DB::transaction(function () use ($task, $data, $actor, $household): Task {
            $attributes = [];

            $scalarMap = [
                'kind' => $data->kind,
                'routine_mode' => $data->routineMode,
                'title' => $data->title,
                'description' => $data->description,
                'category' => $data->category,
                'priority' => $data->priority,
                'state' => $data->state,
                'due_date' => $data->dueDate?->toDateString(),
                'due_time' => $data->dueTime,
                'assigned_member_id' => $data->assignedMemberId,
                'estimated_minutes' => $data->estimatedMinutes,
                'execution_mode' => $data->executionMode,
                'recurrence_mode' => $data->recurrenceMode,
                'recurrence_frequency' => $data->recurrenceFrequency,
                'recurrence_interval' => $data->recurrenceInterval,
                'recurrence_starts_at' => $data->recurrenceStartsAt?->toDateString(),
                'recurrence_weekdays' => $data->recurrenceWeekdays,
                'recurrence_ends_at' => $data->recurrenceEndsAt?->toDateString(),
                'inventory_item_id' => $data->inventoryItemId,
                'location_id' => $data->locationId,
                'maintenance_type' => $data->maintenanceType,
                'expected_measurement_label' => $data->expectedMeasurementLabel,
                'expected_measurement_value' => $data->expectedMeasurementValue,
                'expected_measurement_unit' => $data->expectedMeasurementUnit,
                'measurement_mandatory' => $data->measurementMandatory,
                'incident_id' => $data->incidentId,
                'professional_contact_id' => $data->professionalContactId,
                'appointment_at' => $data->appointmentAt,
                'budget_minor' => $data->budgetMinor,
                'material_cost_minor' => $data->materialCostMinor,
                'currency' => $data->currency,
            ];
            foreach ($scalarMap as $key => $value) {
                if ($data->has($key)) {
                    $attributes[$key] = $value;
                }
            }
            if ($data->has('recurrence_frequency') && $data->recurrenceFrequency !== null
                && ($attributes['recurrence_mode'] ?? null) === null) {
                $attributes['recurrence_mode'] = TaskRecurrenceMode::FixedCalendar;
            }

            if ($data->has('recurrence_frequency') && $data->recurrenceFrequency === null) {
                $attributes = array_merge($attributes, [
                    'recurrence_mode' => null,
                    'recurrence_interval' => null,
                    'recurrence_starts_at' => null,
                    'recurrence_weekdays' => null,
                    'recurrence_ends_at' => null,
                    'recurrence_next_at' => null,
                ]);
            }
            if ($data->has('recurrence_frequency') && $data->recurrenceFrequency !== null
                && ! $data->has('recurrence_mode')) {
                $attributes['recurrence_mode'] = $data->recurrenceMode;
            }
            if ($data->has('recurrence_frequency') && $data->recurrenceFrequency !== null
                && ! $data->has('recurrence_interval')) {
                $attributes['recurrence_interval'] = max(1, (int) ($data->recurrenceInterval ?? 1));
            }

            if ($data->newProfessionalContact !== null && $data->professionalContactId === null) {
                $contact = $this->quickContacts->execute($household, $actor, $data->newProfessionalContact);
                $attributes['professional_contact_id'] = $contact->id;
            }

            if ($data->clearEconomicLink) {
                $attributes['economic_transaction_id'] = null;
            } elseif ($data->economyLink !== null) {
                $attributes['economic_transaction_id'] = $this->economyLinks->execute(
                    $household,
                    $actor,
                    $data->economyLink->toInventoryLink(),
                    null,
                    $data->currency ?? $task->currency,
                    $data->title,
                );
            }

            $oldIncidentId = $task->incident_id;
            $task->update($attributes);
            $task->refresh();

            if ($data->has('incident_id') && $oldIncidentId !== $task->incident_id) {
                if ($oldIncidentId !== null) {
                    $old = Incident::query()->find($oldIncidentId);
                    $old?->tasks()->detach($task->id);
                }
                if ($task->incident_id !== null) {
                    $new = Incident::query()->find($task->incident_id);
                    $new?->tasks()->syncWithoutDetaching([$task->id]);
                }
            }

            if ($data->hasChecklistSteps) {
                $this->nested->writeChecklistSteps($task, $data->checklistSteps, true);
            }
            if ($data->hasMaterials) {
                $this->nested->writeMaterials($task, $data->materials, $household, $task->currency, true);
            }
            if ($data->hasRotation) {
                $this->nested->writeRotation($task, $data->rotationMemberIds);
            }
            if ($data->hasReminderRules) {
                $this->nested->writeReminderRules($task, $data->reminderRules, $household, true);
            }
            if ($data->hasRemoveDocumentIds && $data->removeDocumentIds !== []) {
                $documents = TaskDocument::query()
                    ->where('task_id', $task->id)
                    ->whereNull('occurrence_id')
                    ->whereIn('id', $data->removeDocumentIds)
                    ->get();
                foreach ($documents as $document) {
                    $this->documentStorage->delete($document);
                }
            }
            if ($data->hasDocuments) {
                $this->nested->writeDocuments($task, $data->documents, $actor, false);
            }

            $resetSchedule = $data->has('due_date')
                || $data->has('due_time')
                || $data->has('assigned_member_id')
                || $data->has('recurrence_frequency')
                || $data->has('recurrence_mode')
                || $data->has('recurrence_starts_at')
                || $data->has('recurrence_weekdays')
                || $data->has('recurrence_ends_at')
                || $data->hasRotation;
            if ($resetSchedule) {
                $task->occurrences()
                    ->where('status', 'pending')
                    ->delete();
                $this->occurrences->ensureInitialOccurrence($task->refresh());
            }

            if ($data->saveAsTemplate) {
                app(SaveTaskAsTemplate::class)->execute(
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
                'occurrences',
            ]);
        });
    }

    private function validateReferences(Household $household, TaskData $data, User $actor): void
    {
        if ($data->has('title') && $data->title === '') {
            throw ValidationException::withMessages(['title' => 'The task name is required.']);
        }
        if ($data->has('assigned_member_id') && $data->assignedMemberId !== null) {
            $this->guard->assertHouseholdMember($household, $data->assignedMemberId, 'assigned_member_id');
        }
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
