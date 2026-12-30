<?php

namespace Tests\Feature\Tasks;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndPermissionsTasksSeederTest extends TestCase
{
    use RefreshDatabase;

    public const array TASKS_ROUTES = [
        'households.tasks.index',
        'households.tasks.calendar',
        'households.tasks.create',
        'households.tasks.store',
        'households.tasks.show',
        'households.tasks.edit',
        'households.tasks.update',
        'households.tasks.destroy',
        'households.tasks.complete',
        'households.tasks.start',
        'households.tasks.pause',
        'households.tasks.resume',
        'households.tasks.archive',
        'households.tasks.duplicate',
        'households.tasks.reschedule',
        'households.tasks.reassign',
        'households.tasks.rotations.update',
        'households.tasks.comments.store',
        'households.tasks.executions.show',
        'households.tasks.executions.start',
        'households.tasks.executions.pause',
        'households.tasks.executions.resume',
        'households.tasks.executions.complete',
        'households.tasks.executions.finalize',
        'households.tasks.routines.index',
        'households.tasks.routines.show',
        'households.tasks.routines.start',
        'households.tasks.routines.pause',
        'households.tasks.routines.resume',
        'households.tasks.routines.finish',
        'households.tasks.routines.archive',
        'households.tasks.routines.duplicate',
        'households.tasks.maintenance.index',
        'households.tasks.family.index',
        'households.tasks.history.index',
        'households.tasks.history.show',
        'households.tasks.incidents.index',
        'households.tasks.incidents.create',
        'households.tasks.incidents.store',
        'households.tasks.incidents.show',
        'households.tasks.incidents.edit',
        'households.tasks.incidents.update',
        'households.tasks.incidents.resolve',
        'households.tasks.incidents.destroy',
        'households.tasks.templates.index',
        'households.tasks.templates.create',
        'households.tasks.templates.store',
        'households.tasks.templates.show',
        'households.tasks.templates.edit',
        'households.tasks.templates.update',
        'households.tasks.templates.destroy',
        'households.tasks.templates.preview',
        'households.tasks.templates.use',
    ];

    public function test_tasks_permissions_are_seeded_in_their_group_and_roles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $group = PermissionGroup::query()->where('key', 'tasks')->first();
        $this->assertNotNull($group);

        $seeded = Permission::query()
            ->whereIn('route_name', self::TASKS_ROUTES)
            ->get()
            ->keyBy('route_name');

        foreach (self::TASKS_ROUTES as $routeName) {
            $this->assertTrue($seeded->has($routeName), "Missing permission {$routeName}");
            $this->assertSame($group->id, $seeded->get($routeName)->permission_group_id);
        }

        $userRole = Role::query()->where('slug', 'user')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $userRoutes = $userRole->permissions()->pluck('route_name');
        $adminRoutes = $adminRole->permissions()->pluck('route_name');

        foreach (self::TASKS_ROUTES as $routeName) {
            $this->assertContains($routeName, $userRoutes);
            $this->assertContains($routeName, $adminRoutes);
        }
    }

    public function test_tasks_permission_labels_exist_in_both_locales(): void
    {
        $translator = app('translator');

        foreach (['en-US', 'es-ES'] as $locale) {
            $group = $translator->get('permissions.groups.tasks', [], $locale);
            $this->assertNotSame('permissions.groups.tasks', $group);
            $this->assertNotSame('', $group);

            /** @var array{items: array<string, array{title: string, description: string}>} $permissions */
            $permissions = require lang_path($locale.'/permissions.php');

            foreach (self::TASKS_ROUTES as $routeName) {
                $this->assertArrayHasKey($routeName, $permissions['items']);
                $this->assertNotSame('', $permissions['items'][$routeName]['title']);
                $this->assertNotSame('', $permissions['items'][$routeName]['description']);
            }
        }
    }

    public function test_permission_route_names_stay_deterministic_sorted_and_unique(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('user');

        $first = $user->getPermissionRouteNames()->values()->all();
        request()->attributes->remove('global_permissions.'.$user->id);
        $second = $user->getPermissionRouteNames()->values()->all();

        $this->assertSame($first, $second);
        $sorted = $first;
        sort($sorted);
        $this->assertSame($sorted, $first);
        $this->assertSame(array_values(array_unique($first)), $first);
        $this->assertContains('households.tasks.index', $first);
        $this->assertContains('households.tasks.templates.use', $first);
    }
}
