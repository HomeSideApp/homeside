<?php

namespace Tests\Feature\Lists;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\ShoppingList;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ListSharePermissionRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_no_longer_defines_or_grants_the_share_list_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertDatabaseMissing('permissions', ['route_name' => 'households.lists.share']);
        $this->assertDatabaseHas('permissions', ['route_name' => 'households.lists.index']);

        $userRole = Role::query()->where('slug', 'user')->firstOrFail();
        $this->assertFalse(
            $userRole->permissions()->where('route_name', 'households.lists.share')->exists()
        );
    }

    public function test_migration_detaches_and_deletes_only_the_share_list_permission(): void
    {
        $group = PermissionGroup::create(['key' => 'lists']);
        $share = Permission::create([
            'route_name' => 'households.lists.share',
            'permission_group_id' => $group->id,
        ]);
        $keep = Permission::create([
            'route_name' => 'households.lists.index',
            'permission_group_id' => $group->id,
        ]);
        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        DB::table('roles_permissions')->insert([
            ['role_id' => $role->id, 'permission_id' => $share->id],
            ['role_id' => $role->id, 'permission_id' => $keep->id],
        ]);

        $migration = require database_path('migrations/2026_12_19_000002_delete_households_lists_share_permission.php');
        $migration->up();

        $this->assertDatabaseMissing('permissions', ['id' => $share->id]);
        $this->assertDatabaseHas('permissions', ['id' => $keep->id]);
        $this->assertDatabaseMissing('roles_permissions', ['permission_id' => $share->id]);
        $this->assertDatabaseHas('roles_permissions', [
            'role_id' => $role->id,
            'permission_id' => $keep->id,
        ]);

        $migration->down();

        $this->assertDatabaseMissing('permissions', ['route_name' => 'households.lists.share']);
    }

    public function test_seeder_no_longer_defines_or_grants_the_edit_list_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertDatabaseMissing('permissions', ['route_name' => 'households.lists.edit']);
        $this->assertDatabaseHas('permissions', ['route_name' => 'households.lists.update']);

        $userRole = Role::query()->where('slug', 'user')->firstOrFail();
        $this->assertFalse(
            $userRole->permissions()->where('route_name', 'households.lists.edit')->exists()
        );
        $this->assertTrue(
            $userRole->permissions()->where('route_name', 'households.lists.update')->exists()
        );
    }

    public function test_migration_detaches_and_deletes_only_the_edit_list_permission(): void
    {
        $group = PermissionGroup::create(['key' => 'lists']);
        $edit = Permission::create([
            'route_name' => 'households.lists.edit',
            'permission_group_id' => $group->id,
        ]);
        $keep = Permission::create([
            'route_name' => 'households.lists.update',
            'permission_group_id' => $group->id,
        ]);
        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        DB::table('roles_permissions')->insert([
            ['role_id' => $role->id, 'permission_id' => $edit->id],
            ['role_id' => $role->id, 'permission_id' => $keep->id],
        ]);

        $migration = require database_path('migrations/2026_12_19_000003_delete_households_lists_edit_permission.php');
        $migration->up();

        $this->assertDatabaseMissing('permissions', ['id' => $edit->id]);
        $this->assertDatabaseHas('permissions', ['id' => $keep->id]);
        $this->assertDatabaseMissing('roles_permissions', ['permission_id' => $edit->id]);
        $this->assertDatabaseHas('roles_permissions', [
            'role_id' => $role->id,
            'permission_id' => $keep->id,
        ]);

        $migration->down();

        $this->assertDatabaseMissing('permissions', ['route_name' => 'households.lists.edit']);
    }

    public function test_edit_list_routes_are_removed(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $role = Role::query()->where('slug', 'user')->firstOrFail();
        $user->assignRole($role);
        $user->update(['households_enabled' => true]);

        $household = Household::factory()->create(['created_by' => $user->id]);
        HouseholdMember::create([
            'user_id' => $user->id,
            'household_id' => $household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $user->update(['active_household_id' => $household->id]);

        $personalList = ShoppingList::factory()->create([
            'created_by' => $user->id,
            'household_id' => null,
        ]);
        $householdList = ShoppingList::factory()->create([
            'created_by' => $user->id,
            'household_id' => $household->id,
        ]);

        $this->assertFalse(Route::has('lists.edit'));
        $this->assertFalse(Route::has('households.lists.edit'));

        $this->actingAs($user)
            ->get("/lists/{$personalList->id}/edit")
            ->assertNotFound();

        $this->actingAs($user)
            ->get("/households/{$household->id}/lists/{$householdList->id}/edit")
            ->assertNotFound();
    }
}
