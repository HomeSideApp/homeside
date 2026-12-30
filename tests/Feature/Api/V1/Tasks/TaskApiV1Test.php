<?php

namespace Tests\Feature\Api\V1\Tasks;

use App\Models\Incident;
use App\Models\TaskTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class TaskApiV1Test extends TasksApiTestCase
{
    public function test_tasks_crud_filters_pagination_validation_and_lifecycle_actions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera', 'quantity' => 3]);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $contact = $this->makeContact($household, 'Técnico Gas');
        Sanctum::actingAs($user);

        $created = $this->postJson(route('api.v1.households.tasks.store', $household), [
            'kind' => 'task',
            'title' => 'Sacar la basura',
            'description' => 'Cada noche',
            'category' => 'cleaning',
            'priority' => 'high',
            'due_date' => '2026-12-25',
            'due_time' => '20:00',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 15,
            'checklist_steps' => [['title' => 'Cerrar bolsa', 'is_required' => true]],
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Bolsa', 'quantity' => 1]],
            'rotation' => ['member_ids' => [$member->id]],
            'reminder_rules' => [['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]]],
            'professional_contact_id' => $contact->id,
            'budget_minor' => 1000,
            'currency' => 'EUR',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Sacar la basura')
            ->assertJsonPath('data.kind', 'task')
            ->assertJsonPath('data.category', 'cleaning')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.assigned_member_name', $member->user?->name)
            ->assertJsonPath('data.rotation.member_ids.0', $member->id)
            ->assertJsonPath('data.checklist_steps.0.title', 'Cerrar bolsa')
            ->assertJsonPath('data.materials.0.stock_status', 'available')
            ->assertJsonStructure(['data' => ['id', 'occurrences', 'reminder_rules', 'links' => ['self', 'edit', 'execution', 'finalize']]]);

        $taskId = (string) $created->json('data.id');
        $this->postJson(route('api.v1.households.tasks.store', $household), [
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
            'inventory_item_id' => $item->id,
        ])->assertCreated();

        $this->getJson(route('api.v1.households.tasks.index', ['household' => $household, 'search' => 'basura']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $taskId)
            ->assertJsonPath('meta.total', 1);

        $this->getJson(route('api.v1.households.tasks.index', ['household' => $household, 'kind' => 'maintenance']))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(route('api.v1.households.tasks.index', ['household' => $household, 'per_page' => 1]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.per_page', 1)->assertJsonPath('meta.total', 2);

        $this->postJson(route('api.v1.households.tasks.store', $household), ['title' => ''])
            ->assertStatus(422)->assertJsonPath('code', 'validation_failed')->assertJsonValidationErrors('title');
        $this->postJson(route('api.v1.households.tasks.store', $household), [
            'title' => 'Inválida',
            'economic_transaction_id' => '00000000-0000-0000-0000-000000000001',
            'new_expense' => ['title' => 'Gasto', 'amount_minor' => 100],
        ])->assertStatus(422)->assertJsonValidationErrors('economic_transaction_id');

        $this->getJson(route('api.v1.households.tasks.show', [$household, $taskId]))
            ->assertOk()
            ->assertJsonPath('data.id', $taskId)
            ->assertJsonPath('data.checklist_steps.0.title', 'Cerrar bolsa');

        $this->patchJson(route('api.v1.households.tasks.update', [$household, $taskId]), [
            'title' => 'Sacar la basura editada',
            'kind' => 'task',
            'category' => 'cleaning',
            'priority' => 'normal',
            'state' => 'pending',
            'due_date' => '2026-12-26',
            'checklist_steps' => [['title' => 'Paso actualizado']],
        ])->assertOk()
            ->assertJsonPath('data.title', 'Sacar la basura editada')
            ->assertJsonPath('data.checklist_steps.0.title', 'Paso actualizado');

        $this->postJson(route('api.v1.households.tasks.start', [$household, $taskId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson(route('api.v1.households.tasks.pause', [$household, $taskId]), [])
            ->assertOk()->assertJsonPath('data.status', 'paused');
        $this->postJson(route('api.v1.households.tasks.resume', [$household, $taskId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson(route('api.v1.households.tasks.complete', [$household, $taskId]), ['notes' => 'Hecha'])
            ->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.notes', 'Hecha');

        $this->postJson(route('api.v1.households.tasks.reschedule', [$household, $taskId]), [
            'due_date' => '2026-12-27',
            'scope' => 'single',
        ])->assertOk()->assertJsonPath('data.due_date', '2026-12-27');

        $this->postJson(route('api.v1.households.tasks.reassign', [$household, $taskId]), [
            'assigned_member_id' => $member->id,
        ])->assertOk()->assertJsonPath('data.assigned_member_id', $member->id);

        $this->putJson(route('api.v1.households.tasks.rotations.update', [$household, $taskId]), [
            'member_ids' => [$member->id],
            'next_member_id' => $member->id,
        ])->assertOk()->assertJsonPath('data.rotation.next_member_id', $member->id);

        $duplicate = $this->postJson(route('api.v1.households.tasks.duplicate', [$household, $taskId]), [])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Sacar la basura editada');
        $copyId = (string) $duplicate->json('data.id');
        $this->assertNotSame($taskId, $copyId);

        $this->postJson(route('api.v1.households.tasks.archive', [$household, $copyId]), [])
            ->assertOk()->assertJsonPath('data.state', 'archived');
        $this->deleteJson(route('api.v1.households.tasks.destroy', [$household, $taskId]))
            ->assertOk()->assertJsonPath('data.state', 'cancelled');
    }

    public function test_calendar_routines_maintenance_family_and_history_endpoints(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera', 'quantity' => 2]);
        Sanctum::actingAs($user);

        $routineResponse = $this->postJson(route('api.v1.households.tasks.store', $household), [
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'title' => 'Limpieza semanal',
            'category' => 'cleaning',
            'due_date' => '2026-12-25',
            'rotation' => ['member_ids' => [$member->id]],
            'checklist_steps' => [
                ['title' => 'Barrer', 'is_required' => true, 'position' => 0],
                ['title' => 'Fregar', 'is_required' => true, 'position' => 1],
            ],
        ])->assertCreated();
        $routineId = (string) $routineResponse->json('data.id');
        $steps = $routineResponse->json('data.checklist_steps');
        $stepId = (string) $steps[0]['id'];

        $maintenanceResponse = $this->postJson(route('api.v1.households.tasks.store', $household), [
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
            'assigned_member_id' => $member->id,
            'inventory_item_id' => $item->id,
            'budget_minor' => 12000,
            'currency' => 'EUR',
        ])->assertCreated();
        $maintenanceId = (string) $maintenanceResponse->json('data.id');

        $this->getJson(route('api.v1.households.tasks.calendar', [
            'household' => $household,
            'view' => 'month',
            'date' => '2026-12-25',
            'type' => 'maintenance',
        ]))->assertOk()
            ->assertJsonPath('meta.start', '2026-12-01')
            ->assertJsonPath('meta.end', '2026-12-31')
            ->assertJsonPath('data.0.title', 'Revisar caldera');

        $this->getJson(route('api.v1.households.tasks.calendar', ['household' => $household, 'view' => 'week', 'date' => '2026-12-25']))
            ->assertOk()->assertJsonPath('meta.start', '2026-12-21')->assertJsonPath('meta.end', '2026-12-27');
        $this->getJson(route('api.v1.households.tasks.calendar', ['household' => $household, 'view' => 'day', 'date' => '2026-12-25']))
            ->assertOk()->assertJsonPath('meta.start', '2026-12-25');
        $this->getJson(route('api.v1.households.tasks.calendar', ['household' => $household, 'view' => 'agenda', 'date' => '2026-12-25', 'days' => 5]))
            ->assertOk()->assertJsonPath('meta.end', '2026-12-29');

        $this->getJson(route('api.v1.households.tasks.routines.index', ['household' => $household, 'search' => 'Limpieza']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $routineId);
        $this->getJson(route('api.v1.households.tasks.routines.index', ['household' => $household, 'state' => 'pending']))
            ->assertOk()->assertJsonCount(1, 'data');

        $this->getJson(route('api.v1.households.tasks.routines.show', [$household, $routineId]))
            ->assertOk()->assertJsonPath('data.progress.total', 2);

        $this->postJson(route('api.v1.households.tasks.routines.start', [$household, $routineId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson(route('api.v1.households.tasks.routines.steps.complete', [$household, $routineId, $stepId]), [])
            ->assertOk()->assertJsonPath('data.checklist_step_id', $stepId);
        $this->postJson(route('api.v1.households.tasks.routines.pause', [$household, $routineId]), [])
            ->assertOk()->assertJsonPath('data.status', 'paused');
        $this->postJson(route('api.v1.households.tasks.routines.resume', [$household, $routineId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $secondStepId = (string) $steps[1]['id'];
        $this->postJson(route('api.v1.households.tasks.routines.steps.complete', [$household, $routineId, $secondStepId]), [])
            ->assertOk();
        $this->postJson(route('api.v1.households.tasks.routines.finish', [$household, $routineId]), [])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $dup = $this->postJson(route('api.v1.households.tasks.routines.duplicate', [$household, $routineId]), [])->assertCreated();
        $copyRoutineId = (string) $dup->json('data.id');
        $this->postJson(route('api.v1.households.tasks.routines.archive', [$household, $copyRoutineId]), [])
            ->assertOk()->assertJsonPath('data.state', 'archived');

        $this->getJson(route('api.v1.households.tasks.maintenance.index', $household))
            ->assertOk()
            ->assertJsonPath('data.kpis.upcoming', 1)
            ->assertJsonPath('data.rows.0.task_id', $maintenanceId);

        $this->getJson(route('api.v1.households.tasks.family.index', ['household' => $household, 'period' => 'month']))
            ->assertOk()
            ->assertJsonPath('data.period.type', 'month')
            ->assertJsonPath('data.members.0.member_id', $member->id)
            ->assertJsonPath('data.rotations.0.task_id', $routineId);

        $this->postJson(route('api.v1.households.tasks.executions.finalize', [$household, $maintenanceId]), [
            'completed_at' => '2026-12-28 12:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 45,
            'result' => 'correct',
            'measurements' => ['Presión' => '1,4 bar'],
            'real_cost_minor' => 9200,
            'currency' => 'EUR',
        ])->assertOk()->assertJsonPath('data.occurrence.status', 'completed');

        $this->getJson(route('api.v1.households.tasks.history.index', ['household' => $household, 'search' => 'caldera']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.task_id', $maintenanceId);
        $historyId = (string) $this->getJson(route('api.v1.households.tasks.history.index', $household))->json('data.0.id');
        $this->getJson(route('api.v1.households.tasks.history.show', [$household, $historyId]))
            ->assertOk()->assertJsonPath('data.id', $historyId)->assertJsonPath('data.measurements.Presión', '1,4 bar');
    }

    public function test_templates_executions_incidents_and_comments_endpoints(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera', 'quantity' => 10]);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        Sanctum::actingAs($user);

        $template = $this->postJson(route('api.v1.households.tasks.templates.store', $household), [
            'name' => 'Preparación invierno',
            'category' => 'maintenance',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 1,
            'items' => [
                ['kind' => 'maintenance', 'title' => 'Revisar caldera', 'inventory_item_id' => $item->id, 'location_id' => $location->id, 'steps' => ['Comprobar presión']],
                ['kind' => 'task', 'title' => 'Limpiar canalones'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Preparación invierno')
            ->assertJsonPath('data.items_count', 2);
        $templateId = (string) $template->json('data.id');
        $templateItemId = (string) $template->json('data.items.0.id');

        $this->getJson(route('api.v1.households.tasks.templates.index', ['household' => $household, 'search' => 'invierno']))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(route('api.v1.households.tasks.templates.show', [$household, $templateId]))
            ->assertOk()->assertJsonPath('data.id', $templateId)->assertJsonPath('data.items.0.title', 'Revisar caldera');
        $this->patchJson(route('api.v1.households.tasks.templates.update', [$household, $templateId]), [
            'name' => 'Preparación invierno 2027',
            'items' => [['kind' => 'task', 'title' => 'Revisar caldera']],
        ])->assertOk()->assertJsonPath('data.name', 'Preparación invierno 2027')->assertJsonPath('data.items_count', 1);
        $updatedItemId = (string) TaskTemplate::query()->findOrFail($templateId)->items()->firstOrFail()->id;

        $this->getJson(route('api.v1.households.tasks.templates.preview', [
            'household' => $household,
            'template' => $templateId,
            'assigned_member_id' => $member->id,
            'items' => [['id' => $updatedItemId, 'enabled' => true, 'title' => 'Override']],
        ]))->assertOk()->assertJsonPath('data.template.id', $templateId)->assertJsonPath('data.enabled_count', 1);

        $use = $this->postJson(route('api.v1.households.tasks.templates.use', [$household, $templateId]), [
            'starts_at' => '2027-01-10',
            'assigned_member_id' => $member->id,
            'items' => [['id' => $updatedItemId, 'enabled' => true, 'title' => 'Revisión desde plantilla']],
        ])->assertCreated()->assertJsonPath('data.0.title', 'Revisión desde plantilla');
        $templateTaskId = (string) $use->json('data.0.id');

        $this->deleteJson(route('api.v1.households.tasks.templates.destroy', [$household, $templateId]))
            ->assertNoContent();
        $this->assertDatabaseMissing('task_templates', ['id' => $templateId]);

        $maintenance = $this->postJson(route('api.v1.households.tasks.store', $household), [
            'kind' => 'maintenance',
            'title' => 'Intervención API',
            'category' => 'maintenance',
            'due_date' => '2026-12-25',
            'measurement_mandatory' => true,
            'inventory_item_id' => $item->id,
        ])->assertCreated();
        $maintenanceId = (string) $maintenance->json('data.id');

        $this->getJson(route('api.v1.households.tasks.executions.show', [$household, $maintenanceId]))
            ->assertOk()->assertJsonPath('data.task.id', $maintenanceId)->assertJsonPath('data.progress.total', 0);
        $this->postJson(route('api.v1.households.tasks.executions.start', [$household, $maintenanceId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson(route('api.v1.households.tasks.executions.pause', [$household, $maintenanceId]), [])
            ->assertOk()->assertJsonPath('data.status', 'paused');
        $this->postJson(route('api.v1.households.tasks.executions.resume', [$household, $maintenanceId]), [])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->getJson(route('api.v1.households.tasks.executions.finalize.show', [$household, $maintenanceId]))
            ->assertOk()->assertJsonPath('data.task.id', $maintenanceId)->assertJsonStructure(['data' => ['task', 'occurrence', 'progress', 'materials', 'next_recurrence_date']]);

        $this->postJson(route('api.v1.households.tasks.executions.finalize', [$household, $maintenanceId]), [
            'completed_at' => '2026-12-25 12:00:00',
            'completed_by_member_id' => $member->id,
            'result' => 'correct',
            'measurements' => ['Presión' => '1,5 bar'],
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 2]],
        ])->assertOk()
            ->assertJsonPath('data.occurrence.status', 'completed')
            ->assertJsonPath('data.next_occurrence', null);
        $this->assertSame(8.0, (float) $item->refresh()->quantity);

        $this->postJson(route('api.v1.households.tasks.executions.complete', [$household, $templateTaskId]), ['notes' => 'Completada'])
            ->assertOk()->assertJsonPath('data.status', 'completed');

        $incidentResponse = $this->postJson(route('api.v1.households.tasks.incidents.store', $household), [
            'title' => 'Presión irregular',
            'description' => 'Ruido',
            'detected_on' => '2026-12-25',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'photos' => [UploadedFile::fake()->image('averia.jpg', 300, 300)],
            'create_corrective_task' => true,
            'corrective_task' => ['title' => 'Purgar radiadores', 'assigned_member_id' => $member->id],
            'history_note' => 'Detectado',
        ])->assertCreated()
            ->assertJsonPath('data.number', 'INC-001')
            ->assertJsonPath('data.display_number', '#INC-001')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.severity', 'high')
            ->assertJsonPath('data.operational_status', 'partial')
            ->assertJsonPath('data.tasks.0.title', 'Purgar radiadores')
            ->assertJsonCount(1, 'data.photos')
            ->assertJsonPath('data.status_history.0.note', 'Detectado');
        $incidentId = (string) $incidentResponse->json('data.id');
        $photoId = (string) $incidentResponse->json('data.photos.0.id');

        $this->get(route('api.v1.households.tasks.incidents.photos.file', [$household, $incidentId, $photoId]))
            ->assertOk();

        $this->getJson(route('api.v1.households.tasks.incidents.index', [
            'household' => $household,
            'search' => 'Presión',
            'status' => 'open',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'per_page' => 1,
        ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);

        $this->getJson(route('api.v1.households.tasks.incidents.show', [$household, $incidentId]))
            ->assertOk()->assertJsonPath('data.id', $incidentId);
        $this->patchJson(route('api.v1.households.tasks.incidents.update', [$household, $incidentId]), [
            'title' => 'Presión irregular revisada',
            'detected_on' => '2026-12-25',
            'severity' => 'critical',
            'operational_status' => 'out_of_service',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
        ])->assertOk()->assertJsonPath('data.severity', 'critical')->assertJsonPath('data.operational_status', 'out_of_service');

        $this->postJson(route('api.v1.households.tasks.incidents.comments.store', [$household, $incidentId]), [
            'body' => 'Comentario incidencia',
        ])->assertCreated()->assertJsonPath('data.body', 'Comentario incidencia');

        $this->postJson(route('api.v1.households.tasks.incidents.resolve', [$household, $incidentId]), [
            'resolution_notes' => 'Resuelta',
            'operational_status' => 'working',
            'cost_minor' => 4500,
            'currency' => 'EUR',
        ])->assertOk()->assertJsonPath('data.status', 'resolved')->assertJsonPath('data.operational_status', 'working');
        $this->postJson(route('api.v1.households.tasks.incidents.resolve', [$household, $incidentId]), [])
            ->assertStatus(422)->assertJsonValidationErrors('incident');

        $secondIncident = Incident::factory()->forHousehold($household)->create(['number' => 'INC-002', 'title' => 'Eliminar']);
        $this->deleteJson(route('api.v1.households.tasks.incidents.destroy', [$household, $secondIncident]))
            ->assertNoContent();
        $this->assertDatabaseMissing('incidents', ['id' => $secondIncident->id]);

        $this->postJson(route('api.v1.households.tasks.comments.store', [$household, $maintenanceId]), [
            'body' => 'Comentario tarea',
        ])->assertCreated()->assertJsonPath('data.body', 'Comentario tarea');
    }
}
