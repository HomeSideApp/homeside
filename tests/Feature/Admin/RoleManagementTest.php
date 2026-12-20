<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $adminGroup = PermissionGroup::create(['key' => 'admin']);
        Permission::create(['route_name' => 'admin.roles', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.create', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.store', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.show', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.edit', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.update', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.roles.destroy', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'test.permission', 'permission_group_id' => $adminGroup->id]);
    }

    public function test_admin_can_access_roles_page()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.users']);
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->get(route('admin.roles'));

        $response->assertOk();
    }

    public function test_user_without_manage_roles_cannot_access_roles_page()
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        $user->assignRole($role);

        $response = $this->actingAs($user)->get(route('admin.roles'));

        $response->assertForbidden();
    }

    public function test_role_can_be_created()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.create', 'admin.roles.store']);
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.roles'));

        $this->assertDatabaseHas('roles', ['name' => 'editor']);
    }

    public function test_role_name_must_be_unique()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.create', 'admin.roles.store']);
        $admin->assignRole($role);

        Role::create(['name' => 'existing', 'slug' => 'existing']);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'existing',
            'permissions' => [],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_role_permissions_can_be_updated()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.edit', 'admin.roles.update']);
        $admin->assignRole($role);

        $editorRole = Role::create(['name' => 'editor', 'slug' => 'editor']);

        $response = $this->actingAs($admin)->put(route('admin.roles.update', $editorRole), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.roles'));

        $this->assertTrue($editorRole->fresh()->hasPermissionTo('test.permission'));
    }

    public function test_role_can_be_deleted()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.destroy']);
        $admin->assignRole($role);

        $toDelete = Role::create(['name' => 'to-delete', 'slug' => 'to-delete']);

        $response = $this->actingAs($admin)->delete(route('admin.roles.destroy', $toDelete));

        $response->assertRedirect(route('admin.roles'));
        $this->assertDatabaseMissing('roles', ['id' => $toDelete->id]);
    }

    public function test_system_role_cannot_be_edited()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.edit', 'admin.roles.update']);
        $admin->assignRole($role);

        $systemRole = Role::create(['name' => 'System Role', 'slug' => 'system-role', 'is_system' => true]);

        $response = $this->actingAs($admin)->put(route('admin.roles.update', $systemRole), [
            'name' => 'Modified System Role',
            'permissions' => ['test.permission'],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id, 'name' => 'System Role']);
    }

    public function test_system_role_cannot_be_deleted()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.destroy']);
        $admin->assignRole($role);

        $systemRole = Role::create(['name' => 'System Role', 'slug' => 'system-role', 'is_system' => true]);

        $response = $this->actingAs($admin)->delete(route('admin.roles.destroy', $systemRole));

        $response->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
    }

    public function test_system_role_can_be_viewed()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.show']);
        $admin->assignRole($role);

        $systemRole = Role::create(['name' => 'System Role', 'slug' => 'system-role', 'is_system' => true]);
        $systemRole->givePermissionTo(['test.permission']);

        $response = $this->actingAs($admin)->get(route('admin.roles.show', $systemRole));

        $response->assertOk();
    }

    public function test_regular_role_can_be_viewed()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.show']);
        $admin->assignRole($role);

        $regularRole = Role::create(['name' => 'Regular Role', 'slug' => 'regular-role']);
        $regularRole->givePermissionTo(['test.permission']);

        $response = $this->actingAs($admin)->get(route('admin.roles.show', $regularRole));

        $response->assertOk();
    }

    public function test_role_can_be_created_with_an_allowlisted_icon()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.create', 'admin.roles.store']);
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
            'icon' => 'sparkles',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.roles'));

        $this->assertDatabaseHas('roles', ['name' => 'editor', 'icon' => 'sparkles']);

        $index = $this->actingAs($admin)->get(route('admin.roles'));

        $index->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/Roles/Index')
            ->where('roles.data', fn ($roles): bool => collect($roles)->contains(
                fn (array $role): bool => $role['name'] === 'editor' && $role['icon'] === 'sparkles'
            )));
    }

    public function test_role_icon_must_be_in_the_allowlist()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.create', 'admin.roles.store']);
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
            'icon' => 'rocket',
        ]);

        $response->assertSessionHasErrors('icon');
        $this->assertDatabaseMissing('roles', ['name' => 'editor']);
    }

    public function test_role_can_be_created_without_an_icon()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.create', 'admin.roles.store']);
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('roles', ['name' => 'editor', 'icon' => null]);
    }

    public function test_role_icon_can_be_updated_and_cleared()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.roles', 'admin.roles.edit', 'admin.roles.update']);
        $admin->assignRole($role);

        $editor = Role::create(['name' => 'editor', 'slug' => 'editor', 'icon' => 'shield']);

        $this->actingAs($admin)->put(route('admin.roles.update', $editor), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
            'icon' => 'wallet',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('roles', ['id' => $editor->id, 'icon' => 'wallet']);

        $this->actingAs($admin)->put(route('admin.roles.update', $editor), [
            'name' => 'editor',
            'permissions' => ['test.permission'],
            'icon' => '',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('roles', ['id' => $editor->id, 'icon' => null]);
    }
}
