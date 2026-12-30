<?php

namespace Tests\Feature\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskOccurrence;
use App\Models\TaskTemplate;

class TaskPrecognitionTest extends TasksWebTestCase
{
    public function test_precognitive_task_creation_validates_nested_payload_without_side_effects(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 2]);
        $headers = ['Accept' => 'application/json'];
        $payload = [
            'title' => 'Tarea precognitiva',
            'kind' => 'task',
            'category' => 'cleaning',
            'priority' => 'normal',
            'due_date' => '2026-12-26',
            'assigned_member_id' => $member->id,
            'checklist_steps' => [['title' => 'Paso 1']],
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 1]],
            'reminder_rules' => [['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]]],
        ];

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.store', $household), $payload)
            ->assertSuccessfulPrecognition();
        $this->assertSame(0, Task::query()->where('household_id', $household->id)->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.store', $household), array_merge($payload, ['title' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('title');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.store', $household), array_merge($payload, [
                'materials' => [['quantity' => 1]],
            ]))
            ->assertStatus(422)->assertJsonValidationErrors('materials.0.name');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.store', $household), array_merge($payload, [
                'reminder_rules' => [['recipient_member_ids' => [$member->id]]],
            ]))
            ->assertStatus(422)->assertJsonValidationErrors('reminder_rules.0');

        $reader = $this->addMemberWithProfile($household, HouseholdAccessProfile::Reader);
        $this->actingAs($reader)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.store', $household), $payload)
            ->assertForbidden();
        $this->assertSame(0, Task::query()->where('household_id', $household->id)->count());
    }

    public function test_precognitive_task_update_reschedule_and_finalize_have_no_side_effects(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 5]);
        $headers = ['Accept' => 'application/json'];
        $task = Task::factory()->forHousehold($household)->create([
            'title' => 'Revisar caldera',
            'kind' => 'maintenance',
            'measurement_mandatory' => true,
            'inventory_item_id' => $item->id,
        ]);
        $occurrence = TaskOccurrence::factory()->forTask($task)->create([
            'status' => 'in_progress',
            'due_date' => '2026-12-25',
        ]);

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->putJson(route('households.tasks.update', [$household, $task]), [
                'title' => 'Revisar caldera editada',
                'kind' => 'maintenance',
                'checklist_steps' => [['title' => 'Paso nuevo']],
            ])->assertSuccessfulPrecognition();
        $this->assertSame('Revisar caldera', $task->refresh()->title);
        $this->assertSame(0, $task->checklistSteps()->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.reschedule', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'due_date' => '2026-12-30',
                'scope' => 'single',
            ])->assertSuccessfulPrecognition();
        $this->assertSame('2026-12-25', $occurrence->refresh()->due_date->toDateString());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.reschedule', [$household, $task]), [
                'due_date' => '2026-12-30',
                'scope' => 'invalid',
            ])->assertStatus(422)->assertJsonValidationErrors('scope');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.finalize', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'result' => 'correct',
            ])->assertStatus(422)->assertJsonValidationErrors('measurements');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.finalize', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'completed_at' => '2026-12-25 12:00:00',
                'completed_by_member_id' => $member->id,
                'result' => 'correct',
                'measurements' => ['Presión' => '1,4'],
                'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 2]],
            ])->assertSuccessfulPrecognition();
        $this->assertSame('in_progress', $occurrence->refresh()->status->value);
        $this->assertSame(5.0, (float) $item->refresh()->quantity);
        $this->assertDatabaseCount('task_occurrence_materials', 0);
    }

    public function test_precognitive_incident_template_comment_and_routine_step_validation(): void
    {
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $headers = ['Accept' => 'application/json'];
        $task = Task::factory()->forHousehold($household)->create([
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'title' => 'Limpieza',
        ]);
        $step = $task->checklistSteps()->create(['title' => 'Barrer', 'is_required' => true, 'position' => 0]);
        $template = TaskTemplate::factory()->forHousehold($household)->create(['name' => 'Plantilla']);
        $template->items()->create(['title' => 'Item', 'kind' => 'task', 'position' => 0]);

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.incidents.store', $household), [
                'title' => 'Incidencia precognitiva',
                'severity' => 'high',
                'operational_status' => 'partial',
                'create_corrective_task' => true,
                'corrective_task' => ['title' => 'Tarea correctiva'],
            ])->assertSuccessfulPrecognition();
        $this->assertSame(0, Incident::query()->where('household_id', $household->id)->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.incidents.store', $household), ['title' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('title');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.incidents.store', $household), ['title' => 'X', 'severity' => 'extreme'])
            ->assertStatus(422)->assertJsonValidationErrors('severity');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.templates.store', $household), [
                'name' => 'Plantilla precognitiva',
                'items' => [['kind' => 'task', 'title' => 'Paso']],
            ])->assertSuccessfulPrecognition();
        $this->assertSame(1, TaskTemplate::query()->where('household_id', $household->id)->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.templates.store', $household), [
                'name' => '',
                'items' => [['title' => '']],
            ])->assertStatus(422)->assertJsonValidationErrors(['name', 'items.0.title']);

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.templates.use', [$household, $template]), [
                'starts_at' => '2027-01-01',
                'items' => [['id' => $template->items()->firstOrFail()->id, 'enabled' => true]],
            ])->assertSuccessfulPrecognition();
        $this->assertSame(1, Task::query()->where('household_id', $household->id)->where('title', 'Limpieza')->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.comments.store', [$household, $task]), ['body' => 'Comentario'])
            ->assertSuccessfulPrecognition();
        $this->assertSame(0, TaskComment::query()->where('task_id', $task->id)->count());

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.comments.store', [$household, $task]), ['body' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('body');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.routines.steps.complete', [$household, $task, $step->id]), [])
            ->assertSuccessfulPrecognition();
        $this->assertDatabaseCount('task_occurrence_steps', 0);
    }
}
