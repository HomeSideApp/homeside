<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProductIconPropTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['name' => 'Admin']);
        $indexPermission = Permission::create([
            'name' => 'view admin products',
            'route_name' => 'admin.products',
            'description' => 'Ver productos admin',
            'permission_group_id' => $group->id,
        ]);
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $role->syncPermissions([$indexPermission]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);
    }

    public function test_index_page_loads_icons_only_through_a_partial_reload(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products'));

        $response->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/Products/Index')
            ->missing('icons')
            ->reloadOnly('icons', fn (Assert $reload): Assert => $reload
                ->has('icons')
                ->where('icons.0.type', 'static')));
    }
}
