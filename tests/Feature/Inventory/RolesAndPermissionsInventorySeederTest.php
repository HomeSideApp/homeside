<?php

namespace Tests\Feature\Inventory;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndPermissionsInventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public const array INVENTORY_ROUTES = [
        'households.inventory.index',
        'households.inventory.storage.index',
        'households.inventory.move',
        'households.inventory.items.index',
        'households.inventory.items.create',
        'households.inventory.items.store',
        'households.inventory.items.show',
        'households.inventory.items.edit',
        'households.inventory.items.update',
        'households.inventory.items.archive',
        'households.inventory.items.move',
        'households.inventory.items.individualize',
        'households.inventory.items.stock',
        'households.inventory.items.qr',
        'households.inventory.locations.index',
        'households.inventory.locations.create',
        'households.inventory.locations.store',
        'households.inventory.locations.show',
        'households.inventory.locations.edit',
        'households.inventory.locations.update',
        'households.inventory.locations.destroy',
        'households.inventory.locations.move',
        'households.inventory.locations.qr',
        'households.inventory.locations.photo.store',
        'households.inventory.locations.photo.destroy',
        'households.inventory.locations.photo.show',
        'households.inventory.categories.index',
        'households.inventory.loans.index',
        'households.inventory.loans.store',
        'households.inventory.loans.return',
        'households.inventory.scan',
        'households.inventory.qr',
    ];

    public const array ADMIN_INVENTORY_CATEGORY_ROUTES = [
        'admin.inventory-categories.index',
        'admin.inventory-categories.store',
        'admin.inventory-categories.update',
        'admin.inventory-categories.destroy',
    ];

    public function test_inventory_permissions_are_seeded_in_their_group_and_roles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $group = PermissionGroup::query()->where('key', 'inventory')->first();
        $this->assertNotNull($group);

        $seeded = Permission::query()
            ->whereIn('route_name', self::INVENTORY_ROUTES)
            ->get()
            ->keyBy('route_name');

        foreach (self::INVENTORY_ROUTES as $routeName) {
            $this->assertTrue($seeded->has($routeName), "Missing permission {$routeName}");
            $this->assertSame($group->id, $seeded->get($routeName)->permission_group_id);
        }

        $userRole = Role::query()->where('slug', 'user')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $userRoutes = $userRole->permissions()->pluck('route_name');
        $adminRoutes = $adminRole->permissions()->pluck('route_name');

        foreach (self::INVENTORY_ROUTES as $routeName) {
            $this->assertContains($routeName, $userRoutes);
            $this->assertContains($routeName, $adminRoutes);
        }
    }

    public function test_removed_household_category_write_permissions_are_not_seeded(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach ([
            'households.inventory.categories.store',
            'households.inventory.categories.update',
            'households.inventory.categories.destroy',
        ] as $routeName) {
            $this->assertDatabaseMissing('permissions', ['route_name' => $routeName]);
        }
    }

    public function test_admin_inventory_category_permissions_are_admin_only(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $adminGroup = PermissionGroup::query()->where('key', 'admin')->firstOrFail();
        $seeded = Permission::query()
            ->whereIn('route_name', self::ADMIN_INVENTORY_CATEGORY_ROUTES)
            ->get()
            ->keyBy('route_name');

        foreach (self::ADMIN_INVENTORY_CATEGORY_ROUTES as $routeName) {
            $this->assertTrue($seeded->has($routeName), "Missing permission {$routeName}");
            $this->assertSame($adminGroup->id, $seeded->get($routeName)->permission_group_id);
        }

        $userRole = Role::query()->where('slug', 'user')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $userRoutes = $userRole->permissions()->pluck('route_name');
        $adminRoutes = $adminRole->permissions()->pluck('route_name');

        foreach (self::ADMIN_INVENTORY_CATEGORY_ROUTES as $routeName) {
            $this->assertNotContains($routeName, $userRoutes);
            $this->assertContains($routeName, $adminRoutes);
        }
    }

    public function test_inventory_permission_labels_exist_in_both_locales(): void
    {
        $translator = app('translator');

        foreach (['en-US', 'es-ES'] as $locale) {
            $group = $translator->get('permissions.groups.inventory', [], $locale);
            $this->assertNotSame('permissions.groups.inventory', $group);

            /** @var array{items: array<string, array{title: string, description: string}>} $permissions */
            $permissions = require lang_path($locale.'/permissions.php');

            foreach ([...self::INVENTORY_ROUTES, ...self::ADMIN_INVENTORY_CATEGORY_ROUTES] as $routeName) {
                $this->assertArrayHasKey($routeName, $permissions['items']);
                $this->assertNotSame('', $permissions['items'][$routeName]['title']);
                $this->assertNotSame('', $permissions['items'][$routeName]['description']);
            }

            foreach ([
                'households.inventory.categories.store',
                'households.inventory.categories.update',
                'households.inventory.categories.destroy',
            ] as $routeName) {
                $this->assertArrayNotHasKey($routeName, $permissions['items']);
            }
        }
    }
}
