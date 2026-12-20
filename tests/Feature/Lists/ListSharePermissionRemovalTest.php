<?php

namespace Tests\Feature\Lists;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
}
