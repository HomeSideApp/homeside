<?php

namespace Tests\Feature\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrencePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class TaskExecutionPersistenceTest extends TasksWebTestCase
{
    public function test_execution_progress_steps_and_photos_persist_before_finalize_and_reload_shows_them(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $task = Task::factory()->forHousehold($household)->create([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
        ]);
        $step = $task->checklistSteps()->create(['title' => 'Comprobar presión', 'position' => 0, 'is_required' => true]);
        $occurrence = TaskOccurrence::factory()->forTask($task)->create([
            'due_date' => '2026-12-25',
            'status' => 'in_progress',
            'started_at' => '2026-12-25 09:00:00',
            'assigned_member_id' => $member->id,
        ]);

        $this->actingAs($user)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'measurements' => ['Presión' => '1,4 bar'],
            'notes' => 'Avance durante la revisión',
        ])->assertRedirect(route('households.tasks.executions.show', [
            'household' => $household,
            'task' => $task,
            'occurrence_id' => $occurrence->id,
        ]));

        $occurrence->refresh();
        $this->assertSame(['Presión' => '1,4 bar'], $occurrence->measurements);
        $this->assertSame('Avance durante la revisión', $occurrence->notes);
        $this->assertSame('in_progress', $occurrence->status->value);

        $this->actingAs($user)->post(route('households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('task_occurrence_steps', [
            'occurrence_id' => $occurrence->id,
            'checklist_step_id' => $step->id,
        ]);
        $occurrenceStep = $occurrence->occurrenceSteps()->where('checklist_step_id', $step->id)->firstOrFail();
        $this->assertNotNull($occurrenceStep->completed_at);
        $this->assertSame('in_progress', $task->refresh()->state->value);

        $this->actingAs($user)->post(route('households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => false,
        ])->assertRedirect();
        $this->assertNull($occurrenceStep->refresh()->completed_at);

        $this->actingAs($user)->post(route('households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => true,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('households.tasks.executions.photos.store', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'photos' => [UploadedFile::fake()->image('durante.jpg', 300, 300)],
        ])->assertRedirect(route('households.tasks.executions.show', [
            'household' => $household,
            'task' => $task,
            'occurrence_id' => $occurrence->id,
        ]));

        $photo = TaskOccurrencePhoto::query()->where('occurrence_id', $occurrence->id)->firstOrFail();
        Storage::disk('local')->assertExists($photo->path);
        $this->actingAs($user)->get(route('households.tasks.executions.photos.file', [$household, $task, $photo]))
            ->assertOk();

        $this->actingAs($user)->get(route('households.tasks.executions.show', [
            'household' => $household,
            'task' => $task,
            'occurrence_id' => $occurrence->id,
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('tasks/Executions/Show')
            ->where('occurrence.measurements.Presión', '1,4 bar')
            ->where('occurrence.notes', 'Avance durante la revisión')
            ->where('occurrence.photos.0.id', $photo->id)
            ->where('occurrence.photos.0.url', route('households.tasks.executions.photos.file', [$household, $task, $photo]))
            ->where('progress.completed', 1));

        $this->actingAs($user)->delete(route('households.tasks.executions.photos.destroy', [$household, $task, $photo]))
            ->assertRedirect(route('households.tasks.executions.show', [
                'household' => $household,
                'task' => $task,
                'occurrence_id' => $occurrence->id,
            ]));
        $this->assertDatabaseMissing('task_occurrence_photos', ['id' => $photo->id]);
        Storage::disk('local')->assertMissing($photo->path);
    }

    public function test_execution_persistence_validation_authorization_and_completed_occurrence_guard(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $task = Task::factory()->forHousehold($household)->create([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
        ]);
        $step = $task->checklistSteps()->create(['title' => 'Comprobar presión', 'position' => 0]);
        $occurrence = TaskOccurrence::factory()->forTask($task)->create([
            'due_date' => '2026-12-25',
            'status' => 'in_progress',
            'assigned_member_id' => $member->id,
        ]);
        $reader = $this->addMemberWithProfile($household, HouseholdAccessProfile::Reader);

        $this->actingAs($user)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'measurements' => 'no-es-array',
        ])->assertSessionHasErrors('measurements');

        $this->actingAs($user)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => str_repeat('a', 5001),
        ])->assertSessionHasErrors('notes');

        $this->actingAs($user)->post(route('households.tasks.executions.photos.store', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'photos' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('photos.0');

        $this->actingAs($reader)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => 'No autorizado',
        ])->assertForbidden();
        $this->actingAs($reader)->post(route('households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => true,
        ])->assertForbidden();

        [$otherHousehold, $otherAdmin] = $this->makeAdminTasksHousehold();
        $foreignTask = Task::factory()->forHousehold($otherHousehold)->create([
            'kind' => 'maintenance',
            'title' => 'Otra caldera',
        ]);
        $foreignOccurrence = TaskOccurrence::factory()->forTask($foreignTask)->create([
            'due_date' => '2026-12-25',
            'status' => 'in_progress',
        ]);
        $this->actingAs($otherAdmin)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => 'Intrusión',
        ])->assertRedirect(route('households.select'));
        $this->assertNull($occurrence->refresh()->notes);
        $this->actingAs($user)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $foreignOccurrence->id,
            'notes' => 'Ocurrencia ajena',
        ])->assertSessionHasErrors('occurrence');

        $occurrence->update(['status' => 'completed', 'completed_at' => now()]);
        $this->actingAs($user)->post(route('households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => 'Tarde',
        ])->assertSessionHasErrors('occurrence');
        $this->assertNull($occurrence->refresh()->notes);
    }

    public function test_precognitive_execution_progress_and_step_mutations_have_no_side_effects(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $task = Task::factory()->forHousehold($household)->create([
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'due_date' => '2026-12-25',
        ]);
        $step = $task->checklistSteps()->create(['title' => 'Comprobar presión', 'position' => 0]);
        $occurrence = TaskOccurrence::factory()->forTask($task)->create([
            'due_date' => '2026-12-25',
            'status' => 'in_progress',
            'assigned_member_id' => $member->id,
        ]);
        $headers = ['Accept' => 'application/json'];

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.progress', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'measurements' => ['Presión' => '1,4 bar'],
                'notes' => 'Borrador precognitivo',
            ])->assertSuccessfulPrecognition();
        $this->assertNull($occurrence->refresh()->notes);
        $this->assertNull($occurrence->measurements);

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.progress', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'notes' => str_repeat('a', 5001),
            ])->assertStatus(422)->assertJsonValidationErrors('notes');

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.steps.update', [$household, $task, $step->id]), [
                'occurrence_id' => $occurrence->id,
                'completed' => true,
            ])->assertSuccessfulPrecognition();
        $this->assertDatabaseMissing('task_occurrence_steps', [
            'occurrence_id' => $occurrence->id,
            'checklist_step_id' => $step->id,
        ]);

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.executions.photos.store', [$household, $task]), [
                'occurrence_id' => $occurrence->id,
                'photos' => [],
            ])->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->assertDatabaseCount('task_occurrence_photos', 0);
    }
}
