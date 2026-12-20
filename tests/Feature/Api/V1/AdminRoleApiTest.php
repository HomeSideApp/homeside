<?php

namespace Tests\Feature\Api\V1;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminRoleApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $adminGroup = PermissionGroup::create(['key' => 'admin']);
        Permission::create(['route_name' => 'admin.roles', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.store', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.update', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'test.permission', 'permission_group_id' => $adminGroup->id]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->givePermissionTo(Permission::all());
        $admin->assignRole($role);

        return $admin;
    }

    public function test_api_role_store_persists_and_exposes_an_allowlisted_icon(): void
    {
        Sanctum::actingAs($this->createAdmin());

        $response = $this->postJson(route('api.v1.admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['test.permission'],
            'icon' => 'book-open',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Editor')
            ->assertJsonPath('data.icon', 'book-open');

        $this->assertDatabaseHas('roles', ['name' => 'Editor', 'icon' => 'book-open']);

        $this->getJson(route('api.v1.admin.roles.index', ['search' => 'Editor']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Editor')
            ->assertJsonPath('data.0.icon', 'book-open');
    }

    public function test_api_role_store_rejects_a_non_allowlisted_icon(): void
    {
        Sanctum::actingAs($this->createAdmin());

        $this->postJson(route('api.v1.admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['test.permission'],
            'icon' => 'rocket',
        ])->assertUnprocessable()->assertJsonValidationErrors('icon');

        $this->assertDatabaseMissing('roles', ['name' => 'Editor']);
    }

    public function test_api_role_icon_is_optional_and_update_can_set_or_clear_it(): void
    {
        Sanctum::actingAs($this->createAdmin());

        $created = $this->postJson(route('api.v1.admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['test.permission'],
        ])->assertCreated()->assertJsonPath('data.icon', null);

        $roleId = $created->json('data.id');

        $this->patchJson(route('api.v1.admin.roles.update', $roleId), [
            'icon' => 'list-checks',
        ])->assertOk()->assertJsonPath('data.icon', 'list-checks');

        $this->assertDatabaseHas('roles', ['id' => $roleId, 'icon' => 'list-checks']);

        $this->patchJson(route('api.v1.admin.roles.update', $roleId), [
            'icon' => null,
        ])->assertOk()->assertJsonPath('data.icon', null);

        $this->assertDatabaseHas('roles', ['id' => $roleId, 'icon' => null]);
    }
}
