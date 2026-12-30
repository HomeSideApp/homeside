<?php

namespace Tests\Feature\Tasks;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskDocumentKind;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskRescheduleScope;
use App\Enums\Tasks\TaskResult;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use App\Models\Contact;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\IncidentStatusHistory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Task;
use App\Models\TaskChecklistStep;
use App\Models\TaskComment;
use App\Models\TaskDocument;
use App\Models\TaskMaterial;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceMaterial;
use App\Models\TaskOccurrencePhoto;
use App\Models\TaskOccurrenceStep;
use App\Models\TaskReminderDispatch;
use App\Models\TaskReminderRecipient;
use App\Models\TaskReminderRule;
use App\Models\TaskRotation;
use App\Models\TaskRotationMember;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDomainModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_aggregate_casts_relations_and_children(): void
    {
        $household = Household::factory()->create();
        $user = User::factory()->create();
        $member = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
        ]);
        $otherMember = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $location = InventoryLocation::factory()->create(['household_id' => $household->id]);
        $item = InventoryItem::factory()->forHousehold($household)->create(['owner_member_id' => $member->id]);
        $contact = Contact::create([
            'household_id' => $household->id,
            'display_name' => 'Climatizaciones Navarro',
            'type' => 'organization',
        ]);
        $transaction = EconomicTransaction::factory()
            ->forHousehold($household)
            ->createdBy($user)
            ->shared()
            ->create();
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create();

        $incident = Incident::factory()->create([
            'household_id' => $household->id,
            'number' => 'INC-001',
            'title' => 'Presión irregular en caldera',
            'description' => 'La aguja oscila por debajo de 1 bar.',
            'detected_on' => '2026-12-20',
            'severity' => IncidentSeverity::High,
            'operational_status' => IncidentOperationalStatus::Partial,
            'status' => IncidentStatus::Open,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'created_by_member_id' => $member->id,
        ])->refresh();

        $template = TaskTemplate::factory()->create([
            'household_id' => $household->id,
            'name' => 'Preparación para el invierno',
            'category' => TaskCategory::Maintenance,
            'suggested_frequency' => 'Anual (octubre)',
            'recurrence_frequency' => RecurrenceFrequency::Yearly,
            'recurrence_interval' => 1,
            'created_by_member_id' => $member->id,
        ]);

        $templateItem = TaskTemplateItem::factory()->create([
            'template_id' => $template->id,
            'position' => 1,
            'kind' => TaskKind::Maintenance,
            'title' => 'Revisar la caldera',
            'category' => TaskCategory::Maintenance,
            'priority' => TaskPriority::High,
            'maintenance_type' => TaskMaintenanceType::Preventive,
            'estimated_minutes' => 30,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'professional_contact_id' => $contact->id,
            'steps' => ['Comprobar presión', 'Limpiar filtro'],
        ])->refresh();

        $task = Task::factory()->create([
            'household_id' => $household->id,
            'kind' => TaskKind::Maintenance,
            'routine_mode' => TaskRoutineMode::Scheduled,
            'title' => 'Revisar caldera Vaillant',
            'description' => 'Revisión anual preventiva',
            'category' => TaskCategory::Maintenance,
            'priority' => TaskPriority::High,
            'state' => TaskState::InProgress,
            'due_date' => '2026-12-26',
            'due_time' => '09:30:00',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 45,
            'execution_mode' => TaskExecutionMode::Independent,
            'recurrence_mode' => TaskRecurrenceMode::FixedCalendar,
            'recurrence_frequency' => RecurrenceFrequency::Weekly,
            'recurrence_interval' => 2,
            'recurrence_starts_at' => '2026-12-01',
            'recurrence_weekdays' => [1, 3],
            'recurrence_ends_at' => '2027-03-01',
            'recurrence_next_at' => '2026-12-26 09:30:00',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'maintenance_type' => TaskMaintenanceType::Preventive,
            'expected_measurement_label' => 'Presión del circuito',
            'expected_measurement_value' => '1,4',
            'expected_measurement_unit' => 'bar',
            'measurement_mandatory' => true,
            'incident_id' => $incident->id,
            'professional_contact_id' => $contact->id,
            'appointment_at' => '2026-12-26 10:30:00',
            'budget_minor' => 12000,
            'material_cost_minor' => 1450,
            'currency' => 'EUR',
            'economic_transaction_id' => $transaction->id,
            'template_id' => $template->id,
            'paused_at' => null,
            'completed_at' => null,
            'created_by_member_id' => $member->id,
        ])->refresh();

        $this->assertSame(TaskKind::Maintenance, $task->kind);
        $this->assertSame(TaskRoutineMode::Scheduled, $task->routine_mode);
        $this->assertSame(TaskCategory::Maintenance, $task->category);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame(TaskState::InProgress, $task->state);
        $this->assertSame(TaskExecutionMode::Independent, $task->execution_mode);
        $this->assertSame(TaskRecurrenceMode::FixedCalendar, $task->recurrence_mode);
        $this->assertSame(RecurrenceFrequency::Weekly, $task->recurrence_frequency);
        $this->assertSame([1, 3], $task->recurrence_weekdays);
        $this->assertSame(TaskMaintenanceType::Preventive, $task->maintenance_type);
        $this->assertTrue($task->measurement_mandatory);
        $this->assertSame(12000, $task->budget_minor);
        $this->assertSame(1450, $task->material_cost_minor);
        $this->assertSame(45, $task->estimated_minutes);
        $this->assertInstanceOf(CarbonInterface::class, $task->due_date);
        $this->assertInstanceOf(CarbonInterface::class, $task->recurrence_next_at);
        $this->assertInstanceOf(CarbonInterface::class, $task->appointment_at);

        $this->assertSame($household->id, $task->household->id);
        $this->assertSame($member->id, $task->assignedMember?->id);
        $this->assertSame($member->id, $task->createdByMember?->id);
        $this->assertSame($incident->id, $task->incident?->id);
        $this->assertSame($item->id, $task->inventoryItem?->id);
        $this->assertSame($location->id, $task->location?->id);
        $this->assertSame($contact->id, $task->professionalContact?->id);
        $this->assertSame($transaction->id, $task->economicTransaction?->id);
        $this->assertSame($template->id, $task->template?->id);

        $step = TaskChecklistStep::factory()->create([
            'task_id' => $task->id,
            'title' => 'Comprobar presión',
            'instructions' => 'Debe situarse entre 1,2 y 1,5 bar en frío',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 10,
            'is_required' => true,
            'position' => 1,
        ])->refresh();
        $this->assertTrue($step->is_required);
        $this->assertSame(10, $step->estimated_minutes);
        $this->assertSame($member->id, $step->assignedMember?->id);
        $this->assertSame(1, $task->checklistSteps()->count());

        $material = TaskMaterial::factory()->create([
            'task_id' => $task->id,
            'inventory_item_id' => $item->id,
            'name' => 'Junta tórica 3/4"',
            'quantity' => 2,
            'unit' => 'ud',
            'cost_minor' => 1450,
            'currency' => 'EUR',
            'position' => 1,
        ])->refresh();
        $this->assertSame(2.0, $material->quantity);
        $this->assertSame(1450, $material->cost_minor);
        $this->assertSame($item->id, $material->inventoryItem?->id);
        $this->assertSame(1, $task->materials()->count());

        $occurrence = TaskOccurrence::factory()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'due_date' => '2026-12-26',
            'due_time' => '09:30:00',
            'original_due_date' => '2026-12-25',
            'original_due_time' => '09:00:00',
            'status' => TaskOccurrenceStatus::Paused,
            'reschedule_scope' => TaskRescheduleScope::Single,
            'assigned_member_id' => $member->id,
            'started_at' => '2026-12-26 09:35:00',
            'paused_at' => '2026-12-26 09:45:00',
            'completed_at' => null,
            'completed_by_member_id' => null,
            'real_duration_minutes' => 10,
            'result' => TaskResult::Correct,
            'final_equipment_status' => 'operational',
            'measurements' => ['presion' => '1.4', 'unidad' => 'bar'],
            'notes' => 'Pausada para pedir junta',
            'real_cost_minor' => 9200,
            'currency' => 'EUR',
            'paid_by_member_id' => $otherMember->id,
            'economic_transaction_id' => $transaction->id,
        ])->refresh();

        $this->assertSame(TaskOccurrenceStatus::Paused, $occurrence->status);
        $this->assertSame(TaskRescheduleScope::Single, $occurrence->reschedule_scope);
        $this->assertSame(TaskResult::Correct, $occurrence->result);
        $this->assertEquals(['presion' => '1.4', 'unidad' => 'bar'], $occurrence->measurements);
        $this->assertSame(9200, $occurrence->real_cost_minor);
        $this->assertInstanceOf(CarbonInterface::class, $occurrence->due_date);
        $this->assertInstanceOf(CarbonInterface::class, $occurrence->started_at);
        $this->assertSame($task->id, $occurrence->task?->id);
        $this->assertSame($member->id, $occurrence->assignedMember?->id);
        $this->assertSame($otherMember->id, $occurrence->paidByMember?->id);
        $this->assertSame($transaction->id, $occurrence->economicTransaction?->id);
        $this->assertSame(1, $task->occurrences()->count());

        $occurrenceStep = TaskOccurrenceStep::factory()->create([
            'occurrence_id' => $occurrence->id,
            'checklist_step_id' => $step->id,
            'completed_at' => '2026-12-26 09:40:00',
            'completed_by_member_id' => $member->id,
        ])->refresh();
        $this->assertSame($step->id, $occurrenceStep->checklistStep?->id);
        $this->assertSame($member->id, $occurrenceStep->completedByMember?->id);
        $this->assertSame(1, $occurrence->occurrenceSteps()->count());

        $occurrencePhoto = TaskOccurrencePhoto::factory()->create([
            'occurrence_id' => $occurrence->id,
            'uploaded_by_member_id' => $member->id,
            'path' => 'tasks/photo.jpg',
            'mime' => 'image/jpeg',
            'size' => 2048,
            'original_filename' => 'manometro.jpg',
            'sort_order' => 1,
        ])->refresh();
        $this->assertSame(2048, $occurrencePhoto->size);
        $this->assertSame(1, $occurrence->photos()->count());

        $occurrenceMaterial = TaskOccurrenceMaterial::factory()->create([
            'occurrence_id' => $occurrence->id,
            'task_material_id' => $material->id,
            'inventory_item_id' => $item->id,
            'name' => 'Junta tórica 3/4"',
            'quantity' => 2,
            'unit' => 'ud',
            'cost_minor' => 1450,
            'currency' => 'EUR',
            'stock_discounted_at' => '2026-12-26 10:00:00',
        ])->refresh();
        $this->assertSame(2.0, $occurrenceMaterial->quantity);
        $this->assertSame($material->id, $occurrenceMaterial->taskMaterial?->id);
        $this->assertSame(1, $occurrence->materials()->count());

        $rotation = TaskRotation::factory()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'next_member_id' => $otherMember->id,
        ])->refresh();
        $rotationMember = TaskRotationMember::factory()->create([
            'task_rotation_id' => $rotation->id,
            'household_member_id' => $member->id,
            'position' => 1,
        ])->refresh();
        $this->assertSame($member->id, $rotationMember->member?->id);
        $this->assertSame($otherMember->id, $task->rotation?->nextMember?->id);
        $this->assertSame(1, $rotation->members()->count());

        $document = TaskDocument::factory()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'occurrence_id' => $occurrence->id,
            'kind' => TaskDocumentKind::Certificate,
            'title' => 'Certificado revisión 2026',
            'uploaded_by_member_id' => $member->id,
            'linked_document_type' => EconomicDocument::class,
            'linked_document_id' => $economicDocument->id,
        ])->refresh();
        $this->assertSame(TaskDocumentKind::Certificate, $document->kind);
        $this->assertTrue($document->linkedDocument instanceof EconomicDocument);
        $this->assertSame($economicDocument->id, $document->linkedDocument?->id);
        $this->assertSame(1, $task->documents()->count());

        $rule = TaskReminderRule::factory()->create([
            'task_id' => $task->id,
            'offset_minutes' => 1440,
            'remind_at' => null,
            'is_active' => true,
        ])->refresh();
        $this->assertSame(1440, $rule->offset_minutes);
        $this->assertTrue($rule->is_active);
        $recipient = TaskReminderRecipient::factory()->create([
            'task_reminder_rule_id' => $rule->id,
            'household_member_id' => $member->id,
        ])->refresh();
        $this->assertSame($member->id, $recipient->member?->id);
        $dispatch = TaskReminderDispatch::factory()->create([
            'household_id' => $household->id,
            'task_reminder_rule_id' => $rule->id,
            'task_occurrence_id' => $occurrence->id,
            'alert_key' => 'task-reminder:'.$rule->id.':'.$occurrence->id,
            'dispatched_at' => '2026-12-25 09:30:00',
        ])->refresh();
        $this->assertInstanceOf(CarbonInterface::class, $dispatch->dispatched_at);
        $this->assertSame(1, $rule->recipients()->count());
        $this->assertSame(1, $rule->dispatches()->count());

        $rootComment = TaskComment::factory()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'incident_id' => null,
            'author_member_id' => $member->id,
            'body' => '¿Traes la junta?',
        ])->refresh();
        $reply = TaskComment::factory()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'incident_id' => null,
            'parent_id' => $rootComment->id,
            'author_member_id' => $otherMember->id,
            'body' => 'Sí, voy con ella.',
        ])->refresh();
        $this->assertSame($rootComment->id, $reply->parent?->id);
        $this->assertSame($otherMember->id, $reply->authorMember?->id);
        $this->assertSame(1, $rootComment->replies()->count());
        $this->assertSame(2, $task->comments()->count());

        $incident->tasks()->attach($task->id);
        $this->assertSame(1, $task->incidents()->count());
        $this->assertSame(1, $incident->tasks()->count());
        $this->assertSame(1, $task->incident?->tasks()->count());

        $this->assertSame(1, $template->items()->count());
        $this->assertSame($template->id, $templateItem->template?->id);
        $this->assertSame(['Comprobar presión', 'Limpiar filtro'], $templateItem->steps);
        $this->assertSame(TaskKind::Maintenance, $templateItem->kind);

        $this->assertSame(1, $household->tasks()->count());
        $this->assertSame(1, $household->taskTemplates()->count());
        $this->assertSame(1, $household->taskOccurrences()->count());
        $this->assertSame(2, $household->taskComments()->count());
        $this->assertSame(1, $household->incidents()->count());
        $this->assertSame(1, $household->taskDocuments()->count());
        $this->assertSame(1, $member->assignedTasks()->count());
        $this->assertSame(1, $member->createdTasks()->count());
        $this->assertSame(1, $member->taskOccurrences()->count());
        $this->assertSame(1, $member->taskComments()->count());
        $this->assertSame(1, $member->taskRotationMembers()->count());
        $this->assertSame(1, $member->reportedIncidents()->count());
        $this->assertSame(1, $item->tasks()->count());
        $this->assertSame(1, $item->taskMaterials()->count());
        $this->assertSame(1, $location->tasks()->count());
        $this->assertSame(1, $contact->professionalTasks()->count());
        $this->assertSame(1, $contact->taskTemplateItems()->count());
    }

    public function test_incident_casts_photos_history_and_links(): void
    {
        $household = Household::factory()->create();
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $resolver = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $location = InventoryLocation::factory()->create(['household_id' => $household->id]);
        $item = InventoryItem::factory()->forHousehold($household)->create();
        $task = Task::factory()->create([
            'household_id' => $household->id,
            'kind' => TaskKind::Maintenance,
            'maintenance_type' => TaskMaintenanceType::Corrective,
            'title' => 'Revisar fuga',
        ]);

        $incident = Incident::factory()->create([
            'household_id' => $household->id,
            'number' => 'INC-002',
            'title' => 'Fuga en llave de paso',
            'description' => 'Gotea en la conexión inferior',
            'detected_on' => '2026-12-22',
            'severity' => IncidentSeverity::Critical,
            'operational_status' => IncidentOperationalStatus::OutOfService,
            'status' => IncidentStatus::Resolved,
            'resolved_at' => '2026-12-23 12:00:00',
            'resolved_by_member_id' => $resolver->id,
            'resolution_notes' => 'Cambio de junta',
            'cost_minor' => 1450,
            'currency' => 'EUR',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'created_by_member_id' => $member->id,
        ])->refresh();

        $this->assertSame(IncidentSeverity::Critical, $incident->severity);
        $this->assertSame(IncidentOperationalStatus::OutOfService, $incident->operational_status);
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertInstanceOf(CarbonInterface::class, $incident->detected_on);
        $this->assertInstanceOf(CarbonInterface::class, $incident->resolved_at);
        $this->assertSame(1450, $incident->cost_minor);
        $this->assertSame($household->id, $incident->household?->id);
        $this->assertSame($item->id, $incident->inventoryItem?->id);
        $this->assertSame($location->id, $incident->location?->id);
        $this->assertSame($member->id, $incident->createdByMember?->id);
        $this->assertSame($resolver->id, $incident->resolvedByMember?->id);
        $this->assertSame(1, $item->taskIncidents()->count());
        $this->assertSame(1, $location->taskIncidents()->count());
        $this->assertSame(1, $resolver->resolvedIncidents()->count());

        $photo = IncidentPhoto::factory()->create([
            'incident_id' => $incident->id,
            'uploaded_by_member_id' => $member->id,
            'path' => 'incidents/manometro.jpg',
            'mime' => 'image/jpeg',
            'size' => 1800000,
            'original_filename' => 'manometro_caldera_f22.jpg',
            'sort_order' => 1,
        ])->refresh();
        $this->assertSame(1, $incident->photos()->count());
        $this->assertSame($incident->id, $photo->incident?->id);

        $history = IncidentStatusHistory::factory()->create([
            'incident_id' => $incident->id,
            'operational_status' => IncidentOperationalStatus::Partial,
            'status' => IncidentStatus::Open,
            'note' => 'Aviso al seguro',
            'changed_by_member_id' => $member->id,
        ])->refresh();
        $this->assertSame(IncidentOperationalStatus::Partial, $history->operational_status);
        $this->assertSame($member->id, $history->changedByMember?->id);
        $this->assertSame(1, $incident->statusHistory()->count());

        $incidentComment = TaskComment::factory()->create([
            'household_id' => $household->id,
            'task_id' => null,
            'incident_id' => $incident->id,
            'author_member_id' => $member->id,
            'body' => 'Revisado por el fontanero',
        ])->refresh();
        $this->assertSame($incident->id, $incidentComment->incident?->id);
        $this->assertSame(1, $incident->comments()->count());

        $incident->tasks()->attach($task->id);
        $this->assertSame($task->id, $incident->tasks()->first()?->id);
    }
}
