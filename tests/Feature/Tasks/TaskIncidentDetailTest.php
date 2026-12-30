<?php

namespace Tests\Feature\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\Task;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class TaskIncidentDetailTest extends TasksWebTestCase
{
    public function test_incident_detail_inline_photo_upload_delete_and_corrective_task_link_unlink(): void
    {
        Storage::fake('local');
        [$household, $user, $member] = $this->makeAdminTasksHousehold();
        $incident = Incident::factory()->forHousehold($household)->create([
            'number' => 'INC-001',
            'title' => 'Presión irregular',
        ]);
        $task = Task::factory()->forHousehold($household)->create([
            'title' => 'Purgar radiadores',
            'kind' => 'maintenance',
            'state' => 'pending',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
        ]);

        $this->actingAs($user)->get(route('households.tasks.incidents.show', [$household, $incident]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/Incidents/Show')
                ->where('linkable_tasks.0.id', $task->id));

        $this->actingAs($user)->post(route('households.tasks.incidents.photos.store', [$household, $incident]), [
            'photos' => [UploadedFile::fake()->image('detalle.jpg', 300, 300)],
        ])->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));

        $photo = IncidentPhoto::query()->where('incident_id', $incident->id)->firstOrFail();
        Storage::disk('local')->assertExists($photo->path);
        $this->actingAs($user)->delete(route('households.tasks.incidents.photos.destroy', [$household, $incident, $photo]))
            ->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertDatabaseMissing('incident_photos', ['id' => $photo->id]);
        Storage::disk('local')->assertMissing($photo->path);

        $this->actingAs($user)->post(route('households.tasks.incidents.tasks.store', [$household, $incident]), [
            'task_id' => $task->id,
        ])->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertDatabaseHas('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);
        $this->assertSame($incident->id, $task->refresh()->incident_id);

        $this->actingAs($user)->delete(route('households.tasks.incidents.tasks.destroy', [$household, $incident, $task]))
            ->assertRedirect(route('households.tasks.incidents.show', [$household, $incident]));
        $this->assertDatabaseMissing('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);
        $this->assertNull($task->refresh()->incident_id);
    }

    public function test_incident_detail_photo_and_link_validation_authorization_and_precognition(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminTasksHousehold();
        $incident = Incident::factory()->forHousehold($household)->create(['number' => 'INC-001']);
        $task = Task::factory()->forHousehold($household)->create(['title' => 'Purgar radiadores']);
        $reader = $this->addMemberWithProfile($household, HouseholdAccessProfile::Reader);
        $headers = ['Accept' => 'application/json'];

        $this->actingAs($user)->from(route('households.tasks.incidents.show', [$household, $incident]))
            ->post(route('households.tasks.incidents.photos.store', [$household, $incident]), [])
            ->assertSessionHasErrors('photos');
        $this->actingAs($user)->from(route('households.tasks.incidents.show', [$household, $incident]))
            ->post(route('households.tasks.incidents.photos.store', [$household, $incident]), [
                'photos' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')],
            ])->assertSessionHasErrors('photos.0');

        [$otherHousehold] = $this->makeAdminTasksHousehold();
        $foreignTask = Task::factory()->forHousehold($otherHousehold)->create(['title' => 'Ajena']);
        $this->actingAs($user)->from(route('households.tasks.incidents.show', [$household, $incident]))
            ->post(route('households.tasks.incidents.tasks.store', [$household, $incident]), [
                'task_id' => $foreignTask->id,
            ])->assertSessionHasErrors('task_id');

        $this->actingAs($reader)->post(route('households.tasks.incidents.photos.store', [$household, $incident]), [
            'photos' => [UploadedFile::fake()->image('no.jpg', 100, 100)],
        ])->assertForbidden();
        $this->actingAs($reader)->post(route('households.tasks.incidents.tasks.store', [$household, $incident]), [
            'task_id' => $task->id,
        ])->assertForbidden();

        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.incidents.photos.store', [$household, $incident]), ['photos' => []])
            ->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->actingAs($user)->withPrecognition()->withHeaders($headers)
            ->postJson(route('households.tasks.incidents.tasks.store', [$household, $incident]), [
                'task_id' => $task->id,
            ])->assertSuccessfulPrecognition();
        $this->assertDatabaseMissing('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);
        $this->assertDatabaseCount('incident_photos', 0);
    }
}
