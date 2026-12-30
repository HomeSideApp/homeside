<?php

namespace Tests\Feature\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\HouseholdMember;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskTemplate;
use App\Support\HouseholdAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TaskWebMutationsTest extends TasksWebTestCase
{
    public function test_unified_task_crud_lifecycle_rotation_comments_and_validation(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $otherUser = $this->addMemberWithProfile($household, HouseholdAccessProfile::Member);
        $other = HouseholdMember::query()->where('user_id', $otherUser->id)->where('household_id', $household->id)->firstOrFail();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 3]);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $contact = $this->makeContact($household, 'Técnico');

        $created = $this->actingAs($user)->post(route('households.tasks.store', $household), [
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'description' => 'Preventiva anual',
            'category' => 'maintenance',
            'priority' => 'high',
            'due_date' => '2026-12-28',
            'due_time' => '09:30',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 60,
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'yearly',
                'interval' => 1,
                'starts_at' => '2026-12-28',
            ],
            'rotation' => ['member_ids' => [$member->id, $other->id]],
            'checklist_steps' => [
                ['title' => 'Comprobar presión', 'instructions' => '1,4 bar', 'assigned_member_id' => $member->id, 'estimated_minutes' => 15, 'is_required' => true],
            ],
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'maintenance_type' => 'preventive',
            'expected_measurement_label' => 'Presión',
            'expected_measurement_value' => '1,4',
            'expected_measurement_unit' => 'bar',
            'measurement_mandatory' => true,
            'professional_contact_id' => $contact->id,
            'appointment_at' => '2026-12-28 10:00:00',
            'budget_minor' => 12000,
            'currency' => 'EUR',
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 1, 'unit' => 'unit'],
            ],
            'reminder_rules' => [
                ['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]],
            ],
        ]);

        $task = Task::query()->where('household_id', $household->id)->where('title', 'Revisar caldera')->firstOrFail();
        $created->assertRedirect(route('households.tasks.show', [$household, $task]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('tasks.toasts.task_created')]);
        $this->assertSame('maintenance', $task->kind->value);
        $this->assertSame($member->id, $task->assigned_member_id);
        $this->assertSame(1, $task->checklistSteps()->count());
        $this->assertSame(1, $task->materials()->count());
        $this->assertSame(1, $task->reminderRules()->count());
        $this->assertSame([$member->id, $other->id], $task->rotation->members()->pluck('household_member_id')->all());
        $this->assertSame(1, $task->occurrences()->count());

        $invalid = $this->actingAs($user)->from(route('households.tasks.create', $household))
            ->post(route('households.tasks.store', $household), [
                'title' => '',
                'materials' => [['quantity' => 1]],
                'reminder_rules' => [['recipient_member_ids' => [$member->id]]],
            ]);
        $invalid->assertRedirect(route('households.tasks.create', $household));
        $invalid->assertSessionHasErrors(['title', 'materials.0.name', 'reminder_rules.0']);

        $updated = $this->actingAs($user)->put(route('households.tasks.update', [$household, $task]), [
            'title' => 'Revisar caldera editada',
            'kind' => 'maintenance',
            'category' => 'maintenance',
            'priority' => 'normal',
            'state' => 'pending',
            'due_date' => '2026-12-29',
            'checklist_steps' => [['title' => 'Nuevo paso']],
            'rotation' => ['member_ids' => [$other->id]],
        ]);
        $updated->assertRedirect(route('households.tasks.show', [$household, $task]));
        $task->refresh();
        $this->assertSame('Revisar caldera editada', $task->title);
        $this->assertSame('Nuevo paso', $task->checklistSteps()->firstOrFail()->title);
        $this->assertSame([$other->id], $task->rotation->members()->pluck('household_member_id')->all());

        $comment = $this->actingAs($user)->post(route('households.tasks.comments.store', [$household, $task]), [
            'body' => 'Comentario raíz',
        ]);
        $comment->assertRedirect(route('households.tasks.show', [$household, $task]));
        $root = TaskComment::query()->where('task_id', $task->id)->firstOrFail();
        $this->actingAs($user)->post(route('households.tasks.comments.store', [$household, $task]), [
            'body' => 'Respuesta',
            'parent_id' => $root->id,
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));
        $this->assertSame(1, TaskComment::query()->where('parent_id', $root->id)->count());

        $this->actingAs($user)->put(route('households.tasks.rotations.update', [$household, $task]), [
            'member_ids' => [$member->id, $other->id],
            'next_member_id' => $member->id,
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));
        $this->assertSame($member->id, $task->rotation()->firstOrFail()->next_member_id);

        $this->actingAs($user)->post(route('households.tasks.reassign', [$household, $task]), [
            'assigned_member_id' => $other->id,
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));
        $this->assertSame($other->id, $task->refresh()->assigned_member_id);

        $this->actingAs($user)->post(route('households.tasks.reschedule', [$household, $task]), [
            'due_date' => '2026-12-31',
            'due_time' => '18:00',
            'scope' => 'single',
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));
        $this->assertDatabaseHas('task_occurrences', ['task_id' => $task->id, 'due_date' => '2026-12-31']);

        $this->actingAs($user)->post(route('households.tasks.start', [$household, $task]), [])
            ->assertRedirect();
        $this->assertSame('in_progress', $task->refresh()->state->value);
        $this->actingAs($user)->post(route('households.tasks.pause', [$household, $task]), [])
            ->assertRedirect();
        $this->assertSame('waiting', $task->refresh()->state->value);
        $this->actingAs($user)->post(route('households.tasks.resume', [$household, $task]), [])
            ->assertRedirect();
        $this->assertSame('in_progress', $task->refresh()->state->value);

        $this->actingAs($user)->post(route('households.tasks.complete', [$household, $task]), [
            'notes' => 'Hecho',
        ])->assertRedirect(route('households.tasks.show', [$household, $task]));
        $this->assertDatabaseHas('task_occurrences', ['task_id' => $task->id, 'status' => 'completed', 'notes' => 'Hecho']);

        $duplicate = $this->actingAs($user)->post(route('households.tasks.duplicate', [$household, $task]), []);
        $copy = Task::query()->where('household_id', $household->id)->whereKeyNot($task->id)->where('title', $task->title)->firstOrFail();
        $duplicate->assertRedirect(route('households.tasks.show', [$household, $copy]));

        $this->actingAs($user)->post(route('households.tasks.archive', [$household, $copy]), [])
            ->assertRedirect(route('households.tasks.index', $household));
        $this->assertSame('archived', $copy->refresh()->state->value);

        $this->actingAs($user)->delete(route('households.tasks.destroy', [$household, $task]), [])
            ->assertRedirect(route('households.tasks.index', $household));
        $this->assertSame('cancelled', $task->refresh()->state->value);
    }

    public function test_routine_execution_step_finish_duplicate_archive(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $routine = Task::factory()->forHousehold($household)->create([
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'title' => 'Limpieza semanal',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
        ]);
        $stepOne = $routine->checklistSteps()->create(['title' => 'Barrer', 'is_required' => true, 'position' => 0]);
        $stepTwo = $routine->checklistSteps()->create(['title' => 'Fregar', 'is_required' => true, 'position' => 1]);

        $this->actingAs($user)->post(route('households.tasks.routines.start', [$household, $routine]), [])
            ->assertRedirect(route('households.tasks.routines.show', [$household, $routine]));
        $this->assertSame('in_progress', $routine->refresh()->state->value);

        $this->actingAs($user)->post(route('households.tasks.routines.steps.complete', [$household, $routine, $stepOne->id]), [])
            ->assertRedirect();
        $this->actingAs($user)->post(route('households.tasks.routines.steps.complete', [$household, $routine, $stepTwo->id]), [])
            ->assertRedirect();

        $this->actingAs($user)->post(route('households.tasks.routines.finish', [$household, $routine]), [])
            ->assertRedirect(route('households.tasks.routines.show', [$household, $routine]));
        $this->assertDatabaseHas('task_occurrences', ['task_id' => $routine->id, 'status' => 'completed']);

        $this->actingAs($user)->post(route('households.tasks.routines.pause', [$household, $routine]), [])->assertRedirect();
        $this->actingAs($user)->post(route('households.tasks.routines.resume', [$household, $routine]), [])->assertRedirect();

        $duplicate = $this->actingAs($user)->post(route('households.tasks.routines.duplicate', [$household, $routine]), []);
        $copy = Task::query()->where('household_id', $household->id)->whereKeyNot($routine->id)->where('kind', 'routine')->firstOrFail();
        $duplicate->assertRedirect(route('households.tasks.routines.show', [$household, $copy]));
        $this->actingAs($user)->post(route('households.tasks.routines.archive', [$household, $copy]), [])
            ->assertRedirect(route('households.tasks.routines.index', $household));
        $this->assertSame('archived', $copy->refresh()->state->value);
    }

    public function test_execution_finalize_discounts_stock_creates_expense_documents_and_follow_up(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 5]);
        $task = Task::factory()->forHousehold($household)->create([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'measurement_mandatory' => true,
            'inventory_item_id' => $item->id,
            'currency' => 'EUR',
            'assigned_member_id' => $member->id,
        ]);
        $occurrence = $task->occurrences()->create([
            'household_id' => $household->id,
            'due_date' => '2026-12-25',
            'original_due_date' => '2026-12-25',
            'status' => 'in_progress',
            'assigned_member_id' => $member->id,
        ]);
        $material = $task->materials()->create([
            'inventory_item_id' => $item->id,
            'name' => 'Filtro',
            'quantity' => 2,
            'unit' => 'unit',
            'position' => 0,
        ]);

        $this->actingAs($user)->post(route('households.tasks.executions.start', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
        ])->assertRedirect();
        $this->actingAs($user)->post(route('households.tasks.executions.pause', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
        ])->assertRedirect();
        $this->actingAs($user)->post(route('households.tasks.executions.resume', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
        ])->assertRedirect();

        $this->actingAs($user)->from(route('households.tasks.executions.finalize.show', [$household, $task]))
            ->post(route('households.tasks.executions.finalize', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'result' => 'correct',
            ])->assertSessionHasErrors('measurements');

        $valid = $this->actingAs($user)->post(route('households.tasks.executions.finalize', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'completed_at' => '2026-12-25 12:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 60,
            'result' => 'correct',
            'final_equipment_status' => 'operational',
            'measurements' => ['Presión' => '1,4 bar'],
            'notes' => 'Revisión correcta',
            'real_cost_minor' => 5000,
            'currency' => 'EUR',
            'materials' => [
                ['task_material_id' => $material->id, 'inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 2],
            ],
            'new_expense' => ['title' => 'Revisión caldera', 'amount_minor' => 5000, 'currency' => 'EUR'],
            'documents' => [UploadedFile::fake()->create('informe.pdf', 50, 'application/pdf')],
            'document_meta' => [['kind' => 'certificate', 'title' => 'Certificado']],
            'create_follow_up' => true,
            'follow_up_due_date' => '2027-01-10',
            'follow_up_title' => 'Seguimiento caldera',
        ]);

        $valid->assertRedirect(route('households.tasks.history.show', [$household, $occurrence]));
        $this->assertSame(3.0, (float) $item->refresh()->quantity);
        $this->assertDatabaseHas('task_occurrences', ['id' => $occurrence->id, 'status' => 'completed', 'result' => 'correct']);
        $this->assertDatabaseHas('task_occurrence_materials', ['occurrence_id' => $occurrence->id, 'name' => 'Filtro', 'quantity' => 2]);
        $this->assertDatabaseHas('task_documents', ['task_id' => $task->id, 'occurrence_id' => $occurrence->id, 'title' => 'Certificado']);
        $this->assertDatabaseHas('economic_transactions', ['household_id' => $household->id, 'title' => 'Revisión caldera', 'amount_minor' => 5000]);
        $this->assertDatabaseHas('tasks', ['household_id' => $household->id, 'title' => 'Seguimiento caldera', 'due_date' => '2027-01-10']);
    }

    public function test_incident_and_template_mutations(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera']);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $contact = $this->makeContact($household, 'Técnico');

        $created = $this->actingAs($user)->post(route('households.tasks.incidents.store', $household), [
            'title' => 'Presión irregular',
            'description' => 'Ruido en caldera',
            'detected_on' => '2026-12-25',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'photos' => [UploadedFile::fake()->image('averia.jpg', 300, 300)],
            'create_corrective_task' => true,
            'corrective_task' => ['title' => 'Purgar radiadores', 'priority' => 'high', 'assigned_member_id' => $member->id],
            'history_note' => 'Detectado por la noche',
        ]);
        $incident = Incident::query()->where('household_id', $household->id)->firstOrFail();
        $created->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertSame('INC-001', $incident->number);
        $this->assertSame(1, $incident->tasks()->count());
        $this->assertSame(1, $incident->photos()->count());
        $this->assertDatabaseHas('incident_status_history', ['incident_id' => $incident->id, 'note' => 'Detectado por la noche']);

        $photo = $incident->photos()->firstOrFail();
        $this->actingAs($user)->get(route('households.tasks.incidents.photos.file', [$household, $incident, $photo]))
            ->assertOk();

        $this->actingAs($user)->put(route('households.tasks.incidents.update', [$household, $incident]), [
            'title' => 'Presión irregular revisada',
            'detected_on' => '2026-12-25',
            'severity' => 'critical',
            'operational_status' => 'out_of_service',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
        ])->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertSame('Presión irregular revisada', $incident->refresh()->title);
        $this->assertSame('out_of_service', $incident->operational_status->value);

        $this->actingAs($user)->post(route('households.tasks.incidents.comments.store', [$household, $incident]), [
            'body' => 'Avisado al técnico',
        ])->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertSame(1, TaskComment::query()->where('incident_id', $incident->id)->count());

        $this->actingAs($user)->post(route('households.tasks.incidents.resolve', [$household, $incident]), [
            'resolution_notes' => 'Cambiado el filtro',
            'operational_status' => 'working',
            'cost_minor' => 4500,
            'currency' => 'EUR',
        ])->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertSame('resolved', $incident->refresh()->status->value);
        $this->actingAs($user)->from(route('households.tasks.incidents.show', [$household, $incident]))
            ->post(route('households.tasks.incidents.resolve', [$household, $incident]), [])
            ->assertSessionHasErrors('incident');

        $second = Incident::factory()->forHousehold($household)->create(['number' => 'INC-002', 'title' => 'Sin tareas']);
        $this->actingAs($user)->delete(route('households.tasks.incidents.destroy', [$household, $second]), [])
            ->assertRedirect(route('households.tasks.incidents.index', $household));
        $this->assertDatabaseMissing('incidents', ['id' => $second->id]);

        $templateCreate = $this->actingAs($user)->post(route('households.tasks.templates.store', $household), [
            'name' => 'Plantilla invierno',
            'description' => 'Revisión anual',
            'category' => 'maintenance',
            'suggested_frequency' => 'yearly',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 1,
            'items' => [
                ['kind' => 'maintenance', 'title' => 'Revisar caldera', 'inventory_item_id' => $item->id, 'steps' => ['Comprobar presión']],
                ['kind' => 'task', 'title' => 'Limpiar canalones'],
            ],
        ]);
        $template = TaskTemplate::query()->where('household_id', $household->id)->firstOrFail();
        $templateCreate->assertRedirect(route('households.tasks.templates.show', [$household, $template]));
        $this->assertSame(2, $template->items()->count());

        $this->actingAs($user)->put(route('households.tasks.templates.update', [$household, $template]), [
            'name' => 'Plantilla invierno 2027',
            'category' => 'maintenance',
            'items' => [['kind' => 'task', 'title' => 'Revisar caldera']],
        ])->assertRedirect(route('households.tasks.templates.show', [$household, $template]));
        $this->assertSame('Plantilla invierno 2027', $template->refresh()->name);
        $this->assertSame(1, $template->items()->count());

        $this->actingAs($user)->post(route('households.tasks.templates.use', [$household, $template]), [
            'starts_at' => '2027-01-05',
            'assigned_member_id' => $member->id,
            'items' => [['id' => $template->items()->firstOrFail()->id, 'title' => 'Revisar caldera 2027']],
        ])->assertRedirect(route('households.tasks.index', $household));
        $this->assertDatabaseHas('tasks', ['household_id' => $household->id, 'title' => 'Revisar caldera 2027', 'template_id' => $template->id]);

        $this->actingAs($user)->delete(route('households.tasks.templates.destroy', [$household, $template]), [])
            ->assertRedirect(route('households.tasks.templates.index', $household));
        $this->assertDatabaseMissing('task_templates', ['id' => $template->id]);
    }

    public function test_module_gate_tenant_isolation_and_access_profiles(): void
    {
        [$household, $admin, $member] = $this->makeAdminTasksHousehold();
        $task = Task::factory()->forHousehold($household)->create(['title' => 'Tarea del hogar']);
        $reader = $this->addMemberWithProfile($household, HouseholdAccessProfile::Reader);
        $writer = $this->addMemberWithProfile($household, HouseholdAccessProfile::Member);

        $this->actingAs($reader)->get(route('households.tasks.index', $household))->assertOk();
        $this->actingAs($reader)->get(route('households.tasks.show', [$household, $task]))->assertOk();
        $this->actingAs($reader)->post(route('households.tasks.store', $household), ['title' => 'No permitido'])->assertForbidden();
        $this->actingAs($reader)->put(route('households.tasks.update', [$household, $task]), ['title' => 'Hack'])->assertForbidden();
        $this->actingAs($reader)->post(route('households.tasks.complete', [$household, $task]), [])->assertForbidden();

        $this->actingAs($writer)->post(route('households.tasks.store', $household), ['title' => 'Tarea miembro'])
            ->assertRedirect();
        $this->assertDatabaseHas('tasks', ['household_id' => $household->id, 'title' => 'Tarea miembro']);

        [$otherHousehold, $otherAdmin] = $this->makeAdminTasksHousehold();
        $foreignTask = Task::factory()->forHousehold($otherHousehold)->create();
        $foreignIncident = Incident::factory()->forHousehold($otherHousehold)->create();
        $foreignTemplate = TaskTemplate::factory()->forHousehold($otherHousehold)->create();

        $this->actingAs($admin)->get(route('households.tasks.show', [$household, $foreignTask]))->assertNotFound();
        $this->actingAs($admin)->put(route('households.tasks.update', [$household, $foreignTask]), ['title' => 'Hack'])->assertForbidden();
        $this->actingAs($admin)->get(route('households.tasks.incidents.show', [$household, $foreignIncident]))->assertNotFound();
        $this->actingAs($admin)->get(route('households.tasks.templates.show', [$household, $foreignTemplate]))->assertNotFound();

        $household->modules()->where('module', 'tasks')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($admin->id);
        $this->actingAs($admin)->get(route('households.tasks.index', $household))->assertNotFound();
        $this->actingAs($admin)->post(route('households.tasks.store', $household), ['title' => 'Bloqueada'])->assertNotFound();
    }
}
