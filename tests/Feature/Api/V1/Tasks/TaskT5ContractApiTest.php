<?php

namespace Tests\Feature\Api\V1\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrencePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class TaskT5ContractApiTest extends TasksApiTestCase
{
    public function test_execution_progress_step_and_photo_endpoints_persist_and_serialize(): void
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
            'started_at' => '2026-12-25 09:00:00',
            'assigned_member_id' => $member->id,
        ]);
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'measurements' => ['Presión' => '1,4 bar'],
            'notes' => 'Avance API',
        ])->assertOk()
            ->assertJsonPath('data.measurements.Presión', '1,4 bar')
            ->assertJsonPath('data.notes', 'Avance API');

        $this->postJson(route('api.v1.households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => true,
        ])->assertOk()->assertJsonPath('data.checklist_step_id', $step->id);
        $this->assertNotNull($occurrence->occurrenceSteps()->where('checklist_step_id', $step->id)->firstOrFail()->completed_at);

        $this->postJson(route('api.v1.households.tasks.executions.steps.update', [$household, $task, $step->id]), [
            'occurrence_id' => $occurrence->id,
            'completed' => false,
        ])->assertOk()->assertJsonPath('data.completed_at', null);
        $this->assertNull($occurrence->occurrenceSteps()->where('checklist_step_id', $step->id)->firstOrFail()->completed_at);

        $upload = $this->postJson(route('api.v1.households.tasks.executions.photos.store', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'photos' => [UploadedFile::fake()->image('durante.jpg', 300, 300)],
        ])->assertCreated()
            ->assertJsonPath('data.mime', 'image/jpeg')
            ->assertJsonStructure(['data' => ['id', 'original_filename', 'url']]);
        $photoId = (string) $upload->json('data.id');
        $photo = TaskOccurrencePhoto::query()->findOrFail($photoId);
        Storage::disk('local')->assertExists($photo->path);
        $this->get(route('api.v1.households.tasks.executions.photos.file', [$household, $task, $photo]))->assertOk();

        $this->getJson(route('api.v1.households.tasks.executions.show', [
            'household' => $household,
            'task' => $task,
            'occurrence_id' => $occurrence->id,
        ]))->assertOk()
            ->assertJsonPath('data.occurrence.measurements.Presión', '1,4 bar')
            ->assertJsonPath('data.occurrence.notes', 'Avance API')
            ->assertJsonPath('data.occurrence.photos.0.id', $photoId)
            ->assertJsonPath('data.occurrence.photos.0.url', route('api.v1.households.tasks.executions.photos.file', [$household, $task, $photo]));

        $this->deleteJson(route('api.v1.households.tasks.executions.photos.destroy', [$household, $task, $photo]))
            ->assertNoContent();
        $this->assertDatabaseMissing('task_occurrence_photos', ['id' => $photoId]);

        $occurrence->update(['status' => 'completed', 'completed_at' => now()]);
        $this->postJson(route('api.v1.households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => 'Tarde',
        ])->assertStatus(422)->assertJsonValidationErrors('occurrence');

        $reader = $this->addApiMember($household, HouseholdAccessProfile::Reader);
        Sanctum::actingAs($reader);
        $this->postJson(route('api.v1.households.tasks.executions.progress', [$household, $task]), [
            'occurrence_id' => $occurrence->id,
            'notes' => 'No autorizado',
        ])->assertForbidden();
    }

    public function test_task_update_merges_documents_and_removes_only_explicit_ids(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminTasksHousehold();
        Sanctum::actingAs($user);

        $created = $this->post(route('api.v1.households.tasks.store', $household), [
            'title' => 'Revisar caldera',
            'kind' => 'maintenance',
            'documents' => [UploadedFile::fake()->create('manual.pdf', 50, 'application/pdf')],
            'document_meta' => [['kind' => 'manual', 'title' => 'Manual original']],
        ], ['Accept' => 'application/json'])->assertCreated();
        $taskId = (string) $created->json('data.id');
        $original = TaskDocument::query()->where('task_id', $taskId)->firstOrFail();

        $this->post(route('api.v1.households.tasks.update', [$household, $taskId]), [
            '_method' => 'PATCH',
            'title' => 'Revisar caldera editada',
            'kind' => 'maintenance',
            'documents' => [UploadedFile::fake()->create('certificado.pdf', 50, 'application/pdf')],
            'document_meta' => [['kind' => 'certificate', 'title' => 'Certificado nuevo']],
        ], ['Accept' => 'application/json'])->assertOk();
        $this->assertDatabaseHas('task_documents', ['id' => $original->id, 'title' => 'Manual original']);
        $this->assertSame(2, TaskDocument::query()->where('task_id', $taskId)->count());
        $new = TaskDocument::query()->where('task_id', $taskId)->where('id', '!=', $original->id)->firstOrFail();

        $this->patchJson(route('api.v1.households.tasks.update', [$household, $taskId]), [
            'title' => 'Revisar caldera editada',
            'kind' => 'maintenance',
            'remove_document_ids' => [$original->id],
        ])->assertOk();
        $this->assertDatabaseMissing('task_documents', ['id' => $original->id]);
        $this->assertDatabaseHas('task_documents', ['id' => $new->id]);
    }

    public function test_incident_inline_photo_and_corrective_task_endpoints(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminTasksHousehold();
        $incident = Incident::factory()->forHousehold($household)->create([
            'number' => 'INC-001',
            'title' => 'Presión irregular',
        ]);
        $task = Task::factory()->forHousehold($household)->create(['title' => 'Purgar radiadores']);
        Sanctum::actingAs($user);

        $upload = $this->postJson(route('api.v1.households.tasks.incidents.photos.store', [$household, $incident]), [
            'photos' => [UploadedFile::fake()->image('detalle.jpg', 300, 300)],
        ])->assertCreated()->assertJsonCount(1, 'data.photos');
        $photoId = (string) $upload->json('data.photos.0.id');
        $photo = IncidentPhoto::query()->findOrFail($photoId);
        Storage::disk('local')->assertExists($photo->path);
        $this->get(route('api.v1.households.tasks.incidents.photos.file', [$household, $incident, $photo]))->assertOk();

        $this->deleteJson(route('api.v1.households.tasks.incidents.photos.destroy', [$household, $incident, $photo]))
            ->assertNoContent();
        $this->assertDatabaseMissing('incident_photos', ['id' => $photoId]);

        $this->postJson(route('api.v1.households.tasks.incidents.tasks.store', [$household, $incident]), [
            'task_id' => $task->id,
        ])->assertOk()->assertJsonPath('data.tasks.0.id', $task->id);
        $this->assertDatabaseHas('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);
        $this->assertSame($incident->id, $task->refresh()->incident_id);

        $this->deleteJson(route('api.v1.households.tasks.incidents.tasks.destroy', [$household, $incident, $task]))
            ->assertOk()->assertJsonCount(0, 'data.tasks');
        $this->assertDatabaseMissing('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);
        $this->assertNull($task->refresh()->incident_id);

        [$otherHousehold] = $this->makeAdminTasksHousehold();
        $foreignTask = Task::factory()->forHousehold($otherHousehold)->create();
        $this->postJson(route('api.v1.households.tasks.incidents.tasks.store', [$household, $incident]), [
            'task_id' => $foreignTask->id,
        ])->assertStatus(422)->assertJsonValidationErrors('task_id');

        $reader = $this->addApiMember($household, HouseholdAccessProfile::Reader);
        Sanctum::actingAs($reader);
        $this->postJson(route('api.v1.households.tasks.incidents.tasks.store', [$household, $incident]), [
            'task_id' => $task->id,
        ])->assertForbidden();
    }
}
