<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InviteUserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $adminGroup = PermissionGroup::create(['key' => 'admin']);
        Permission::create(['route_name' => 'admin.users.assign-roles', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users.create', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users.store', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users.edit', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users.update', 'permission_group_id' => $adminGroup->id]);
        Permission::create(['route_name' => 'admin.users.destroy', 'permission_group_id' => $adminGroup->id]);

        $listasGroup = PermissionGroup::create(['key' => 'lists']);
        Permission::create(['route_name' => 'lists.index', 'permission_group_id' => $listasGroup->id]);
        Permission::create(['route_name' => 'lists.show', 'permission_group_id' => $listasGroup->id]);
    }

    public function test_admin_can_access_users_page()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.users']);
        $admin->assignRole($role);

        $externalUser = User::factory()->create(['email' => 'external-provider@example.com']);
        $externalUser->googleIdentity()->create(['google_sub' => 'external-provider-sub']);

        $response = $this->actingAs($admin)->get(route('admin.users', [
            'search' => $externalUser->email,
        ]));

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->where('users.data.0.external_providers', ['google'])
            ->where('users.data.0.google_connected', true));
    }

    public function test_user_can_be_created_with_role()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.users', 'admin.users.create', 'admin.users.store', 'admin.users.assign-roles']);
        $admin->assignRole($role);

        Role::create(['name' => 'user', 'slug' => 'user']);

        Notification::fake();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'role' => 'user',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users'));

        $user = User::where('email', 'new@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertNotNull($user->password);

        Notification::assertSentTo($user, InviteUserNotification::class);
    }

    public function test_user_role_can_be_changed()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.users', 'admin.users.edit', 'admin.users.update', 'admin.users.assign-roles']);
        $admin->assignRole($role);

        $user = User::factory()->create();
        $userRole = Role::create(['name' => 'user', 'slug' => 'user']);
        $user->assignRole($userRole);

        Role::create(['name' => 'readonly', 'slug' => 'readonly']);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'readonly',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users'));

        $this->assertTrue($user->fresh()->hasRole('readonly'));
    }

    public function test_user_can_be_deleted()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.users', 'admin.users.destroy']);
        $admin->assignRole($role);

        $user = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $user));

        $response->assertRedirect(route('admin.users'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_email_must_be_unique()
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions(['admin.users', 'admin.users.create', 'admin.users.store', 'admin.users.assign-roles']);
        $admin->assignRole($role);

        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Test',
            'email' => 'taken@example.com',
            'role' => 'user',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_user_without_manage_users_cannot_access()
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        $role->syncPermissions(['lists.index']);
        $user->assignRole($role);

        $response = $this->actingAs($user)->get(route('admin.users'));

        $response->assertForbidden();
    }
}
