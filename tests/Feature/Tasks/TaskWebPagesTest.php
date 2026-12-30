<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CreateIncident;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\CreateTaskTemplate;
use App\Actions\Tasks\FinalizeMaintenance;
use App\Actions\Tasks\StartTask;
use App\Data\Tasks\FinalizeMaintenanceData;
use App\Data\Tasks\IncidentData;
use App\Data\Tasks\TaskData;
use App\Data\Tasks\TaskTemplateData;
use App\Enums\HouseholdAccessProfile;
use App\Models\HouseholdMember;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

class TaskWebPagesTest extends TasksWebTestCase
{
    public function test_hub_calendar_and_routines_pages_render_contract_props(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera', 'quantity' => 2]);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $this->addMemberWithProfile($household, HouseholdAccessProfile::Member);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'task',
            'title' => 'Sacar la basura',
            'category' => 'cleaning',
            'priority' => 'high',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
        ]), $user);

        $maintenance = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
            'inventory_item_id' => $item->id,
        ]), $user);

        $routine = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'title' => 'Limpieza semanal',
            'category' => 'cleaning',
            'due_date' => '2026-12-25',
            'checklist_steps' => [
                ['title' => 'Barrer', 'is_required' => true, 'position' => 0],
                ['title' => 'Fregar', 'is_required' => false, 'position' => 1],
            ],
        ]), $user);
        app(StartTask::class)->execute($routine, $user);
        $enabledModules = $household->modules()->where('enabled', true)->pluck('module')->map(fn (mixed $module): string => (string) $module)->values()->all();

        $this->actingAs($user)->get(route('households.tasks.index', ['household' => $household, 'search' => 'basura']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('tasks/Index')
                ->where('household.id', $household->id)
                ->where('household.name', $household->name)
                ->where('enabled_modules', $enabledModules)
                ->where('permissions.read', true)
                ->where('permissions.write', true)
                ->where('breadcrumbs.0.title', 'Tareas')
                ->where('today', '2026-12-25')
                ->where('kpis.today', 2)
                ->where('kpis.pending', 3)
                ->where('kpis.overdue', 0)
                ->where('kpis.completed', 0)
                ->where('kpis.upcoming_maintenance', 1)
                ->where('total', 1)
                ->where('groups.today.0.title', 'Sacar la basura')
                ->has('right_rail.routine_in_progress')
                ->where('filters.search', 'basura')
                ->has('members', 2)
                ->has('categories', 7)
            );

        $this->actingAs($user)->get(route('households.tasks.calendar', [
            'household' => $household,
            'view' => 'month',
            'date' => '2026-12-25',
            'type' => 'maintenance',
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Calendar')
            ->where('view', 'month')
            ->where('date', '2026-12-25')
            ->where('calendar.start', '2026-12-01')
            ->where('calendar.end', '2026-12-31')
            ->where('calendar.items.0.title', 'Revisar caldera')
            ->where('filters.type', 'maintenance')
            ->has('members', 2)
        );

        $this->actingAs($user)->get(route('households.tasks.routines.index', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Routines/Index')
            ->has('routines', 1)
            ->where('routines.0.id', $routine->id)
            ->where('routines.0.progress.total', 2)
            ->has('members', 2)
            );

        $this->actingAs($user)->get(route('households.tasks.routines.show', [$household, $routine]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Routines/Show')
            ->where('routine.id', $routine->id)
            ->where('progress.total', 2)
            ->has('comments')
            ->has('options.members')
            );

        $this->actingAs($user)->get(route('households.tasks.show', [$household, $task]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Tasks/Show')
            ->where('task.id', $task->id)
            ->where('task.title', 'Sacar la basura')
            ->has('task.checklist_steps')
            ->where('task.rotation', null)
            ->has('progress')
            ->has('materials')
            ->has('comments')
            ->has('next_dates')
            ->has('options')
            );

        $this->actingAs($user)->get(route('households.tasks.show', [$household, $maintenance]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Tasks/Show')
            ->where('task.kind', 'maintenance')
            ->where('task.inventory_item.id', $item->id)
            );
    }

    public function test_task_forms_maintenance_family_history_and_execution_pages_render(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera', 'quantity' => 2]);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $contact = $this->makeContact($household, 'Técnico Gas');
        $this->makeTransaction($household, $user, 9200);
        $otherUser = $this->addMemberWithProfile($household, HouseholdAccessProfile::Member);
        $other = HouseholdMember::query()->where('user_id', $otherUser->id)->where('household_id', $household->id)->firstOrFail();

        $maintenance = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'category' => 'maintenance',
            'maintenance_type' => 'preventive',
            'due_date' => '2026-12-26',
            'assigned_member_id' => $member->id,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'professional_contact_id' => $contact->id,
            'measurement_mandatory' => true,
            'expected_measurement_label' => 'Presión',
            'rotation_member_ids' => [$member->id, $other->id],
            'checklist_steps' => [['title' => 'Comprobar presión', 'is_required' => true]],
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 1]],
            'reminder_rules' => [['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]]],
        ]), $user);

        $this->actingAs($user)->get(route('households.tasks.create', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Tasks/Create')
            ->where('task', null)
            ->has('options.members', 2)
            ->has('options.categories', 7)
            ->has('options.category_suggestions.cleaning')
            ->where('options.inventory_items.0.id', $item->id)
            ->where('options.locations.0.id', $location->id)
            ->has('options.contacts', 1)
            ->has('options.linkable_documents')
            ->has('options.economic_transactions', 1)
            ->has('options.open_incidents')
            ->has('options.templates')
            );

        $this->actingAs($user)->get(route('households.tasks.edit', [$household, $maintenance]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Tasks/Edit')
            ->where('task.id', $maintenance->id)
            ->where('task.checklist_steps.0.title', 'Comprobar presión')
            ->where('task.rotation.member_ids', [$member->id, $other->id])
            ->where('task.reminder_rules.0.offset_minutes', 60)
            ->has('options.inventory_items')
            );

        $this->actingAs($user)->get(route('households.tasks.maintenance.index', [
            'household' => $household,
            'inventory_item_id' => $item->id,
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Maintenance/Index')
            ->where('year', 2026)
            ->where('today', '2026-12-25')
            ->where('kpis.upcoming', 1)
            ->has('rows', 1)
            ->where('rows.0.task_id', $maintenance->id)
            ->has('open_incidents')
            ->where('prefill.inventory_item_id', $item->id)
        );

        $this->actingAs($user)->get(route('households.tasks.family.index', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Family/Index')
            ->where('period.type', 'week')
            ->where('period.start', '2026-12-21')
            ->where('period.end', '2026-12-27')
            ->has('members', 2)
            ->where('members.0.member_id', $member->id)
            ->has('member_options', 2)
            ->has('rotations', 1)
            ->where('rotations.0.next_member_id', $member->id)
            );

        $this->actingAs($user)->get(route('households.tasks.executions.show', [$household, $maintenance]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Executions/Show')
            ->where('task.id', $maintenance->id)
            ->has('occurrence')
            ->has('progress')
            ->has('materials')
            ->has('incident_options')
            ->where('inventory_item_url', route('households.inventory.items.show', [$household, $item]))
            );

        $this->actingAs($user)->get(route('households.tasks.executions.finalize.show', [$household, $maintenance]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Executions/Finalize')
            ->where('task.id', $maintenance->id)
            ->has('occurrence')
            ->has('options.members')
            ->has('options.economic_transactions')
            ->has('materials')
            );

        $occurrence = $maintenance->occurrences()->firstOrFail();
        app(StartTask::class)->execute($maintenance, $user, $occurrence->id);
        app(FinalizeMaintenance::class)->execute($maintenance->fresh(), FinalizeMaintenanceData::fromArray([
            'occurrence_id' => $occurrence->id,
            'completed_at' => '2026-12-25 12:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 45,
            'result' => 'correct',
            'measurements' => ['Presión' => '1,4 bar'],
            'real_cost_minor' => 9200,
            'currency' => 'EUR',
        ]), $user);

        $this->actingAs($user)->get(route('households.tasks.history.index', ['household' => $household, 'search' => 'caldera']))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/History/Index')
            ->where('executions.meta.total', 1)
            ->where('executions.data.0.id', $occurrence->id)
            ->where('filters.search', 'caldera')
            );

        $this->actingAs($user)->get(route('households.tasks.history.show', [$household, $occurrence]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/History/Show')
            ->where('execution.id', $occurrence->id)
            ->where('execution.real_duration_minutes', 45)
            ->where('execution.measurements.Presión', '1,4 bar')
            ->has('execution.materials')
            );
    }

    public function test_templates_and_incidents_pages_render(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Caldera']);
        $location = $this->makeInventoryLocation($household, 'Lavadero');
        $this->makeTransaction($household, $user, 5000);

        $template = app(CreateTaskTemplate::class)->execute($household, TaskTemplateData::fromArray([
            'name' => 'Preparación invierno',
            'category' => 'maintenance',
            'suggested_frequency' => 'yearly',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 1,
            'items' => [
                ['kind' => 'maintenance', 'title' => 'Revisar caldera', 'inventory_item_id' => $item->id, 'location_id' => $location->id, 'steps' => ['Comprobar presión']],
                ['kind' => 'task', 'title' => 'Limpiar canalones'],
            ],
        ]), $user);

        $incident = app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Presión irregular',
            'detected_on' => '2026-12-25',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'create_corrective_task' => true,
            'corrective_task' => ['title' => 'Purgar radiadores', 'assigned_member_id' => $member->id],
        ]), $user);

        $this->actingAs($user)->get(route('households.tasks.templates.index', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Templates/Index')
            ->where('templates.meta.total', 1)
            ->where('templates.data.0.id', $template->id)
            ->where('templates.data.0.items_count', 2)
            ->has('categories', 7)
            );

        $this->actingAs($user)->get(route('households.tasks.templates.create', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Templates/Create')
            ->where('template', null)
            ->has('options.members')
            );

        $this->actingAs($user)->get(route('households.tasks.templates.show', [$household, $template]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Templates/Preview')
            ->where('mode', 'show')
            ->where('template.id', $template->id)
            ->where('preview.enabled_count', 2)
            );

        $this->actingAs($user)->get(route('households.tasks.templates.edit', [$household, $template]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Templates/Edit')
            ->where('template.id', $template->id)
            );

        $this->actingAs($user)->get(route('households.tasks.templates.preview', [
            'household' => $household,
            'template' => $template,
            'assigned_member_id' => $member->id,
            'items' => [['id' => $template->items[1]->id, 'enabled' => false]],
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Templates/Preview')
            ->where('mode', 'preview')
            ->where('preview.enabled_count', 1)
            ->where('preview.items.0.assigned_member_id', $member->id)
        );

        $this->actingAs($user)->get(route('households.tasks.incidents.index', $household))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Incidents/Index')
            ->where('incidents.meta.total', 1)
            ->where('incidents.data.0.id', $incident->id)
            ->where('incidents.data.0.display_number', '#'.$incident->number)
            ->has('filters')
            );

        $this->actingAs($user)->get(route('households.tasks.incidents.create', ['household' => $household, 'inventory_item_id' => $item->id]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Incidents/Create')
            ->where('incident', null)
            ->where('prefill.inventory_item_id', $item->id)
            ->has('options.inventory_items')
            ->has('options.locations')
            );

        $this->actingAs($user)->get(route('households.tasks.incidents.show', [$household, $incident]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Incidents/Show')
            ->where('incident.id', $incident->id)
            ->where('incident.number', $incident->number)
            ->has('incident.tasks', 1)
            ->has('incident.status_history')
            ->has('comments')
            );

        $this->actingAs($user)->get(route('households.tasks.incidents.edit', [$household, $incident]))
            ->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('tasks/Incidents/Edit')
            ->where('incident.id', $incident->id)
            );
    }
}
