<?php

namespace Tests\Feature\Api\V1\Tasks;

use App\Enums\HouseholdAccessProfile;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Support\HouseholdAccess;
use Laravel\Sanctum\Sanctum;

class TaskApiAccessTest extends TasksApiTestCase
{
    public function test_tasks_api_requires_authentication(): void
    {
        [$household] = $this->makeAdminTasksHousehold();

        $this->getJson(route('api.v1.households.tasks.index', $household))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_non_member_and_disabled_module_are_blocked(): void
    {
        [$household, $admin] = $this->makeAdminTasksHousehold();
        $outsider = User::factory()->create();
        $outsider->assignRole('user');
        Sanctum::actingAs($outsider);

        $this->getJson(route('api.v1.households.tasks.index', $household))
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        Sanctum::actingAs($admin);
        $household->modules()->where('module', 'tasks')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($admin->id);

        $this->getJson(route('api.v1.households.tasks.index', $household))
            ->assertNotFound();
    }

    public function test_reader_can_read_but_cannot_write_and_member_can_write(): void
    {
        [$household, $admin, $member] = $this->makeAdminTasksHousehold();
        $task = Task::factory()->forHousehold($household)->create();
        $reader = $this->addApiMember($household, HouseholdAccessProfile::Reader);
        $writer = $this->addApiMember($household, HouseholdAccessProfile::Member);

        Sanctum::actingAs($reader);
        $this->getJson(route('api.v1.households.tasks.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.tasks.show', [$household, $task]))->assertOk();
        $this->getJson(route('api.v1.households.tasks.calendar', $household))->assertOk();
        $this->getJson(route('api.v1.households.tasks.maintenance.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.tasks.family.index', $household))->assertOk();

        $this->postJson(route('api.v1.households.tasks.store', $household), ['title' => 'No permitido'])
            ->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->putJson(route('api.v1.households.tasks.update', [$household, $task]), ['title' => 'Hack'])
            ->assertForbidden();

        Sanctum::actingAs($writer);
        $this->postJson(route('api.v1.households.tasks.store', $household), ['title' => 'Tarea API miembro'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Tarea API miembro');
    }

    public function test_cross_household_resources_are_hidden_or_rejected(): void
    {
        [$household, $admin] = $this->makeAdminTasksHousehold();
        [$otherHousehold, $otherAdmin] = $this->makeAdminTasksHousehold();
        $otherTask = Task::factory()->forHousehold($otherHousehold)->create();
        $otherIncident = Incident::factory()->forHousehold($otherHousehold)->create();
        $otherTemplate = TaskTemplate::factory()->forHousehold($otherHousehold)->create();
        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.households.tasks.show', [$household, $otherTask]))->assertNotFound();
        $this->putJson(route('api.v1.households.tasks.update', [$household, $otherTask]), ['title' => 'Hack'])->assertForbidden();
        $this->deleteJson(route('api.v1.households.tasks.destroy', [$household, $otherTask]))->assertForbidden();
        $this->getJson(route('api.v1.households.tasks.incidents.show', [$household, $otherIncident]))->assertNotFound();
        $this->postJson(route('api.v1.households.tasks.incidents.resolve', [$household, $otherIncident]), [])->assertForbidden();
        $this->getJson(route('api.v1.households.tasks.templates.show', [$household, $otherTemplate]))->assertNotFound();
        $this->postJson(route('api.v1.households.tasks.templates.use', [$household, $otherTemplate]), [
            'items' => [['id' => '00000000-0000-0000-0000-000000000001', 'enabled' => true]],
        ])->assertForbidden();
    }
}
