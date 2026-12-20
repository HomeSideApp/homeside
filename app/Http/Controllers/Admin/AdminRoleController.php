<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Http\Requests\DeleteAdminRoleRequest;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the admin role CRUD.
 */
class AdminRoleController extends Controller
{
    /**
     * List roles with optional search.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return Response The HTTP response.
     */
    public function index(Request $request): Response
    {
        $query = Role::withCount('users', 'permissions');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $roles = $query->orderBy('name')
            ->paginate($request->input('perPage', 10))
            ->withQueryString();

        return Inertia::render('admin/Roles/Index', [
            'roles' => $roles->through(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'icon' => $role->icon,
                'users_count' => $role->users_count,
                'permissions_count' => $role->permissions_count,
                'is_system' => $role->is_system,
            ]),
            'filters' => $request->only(['search', 'perPage']),
        ]);
    }

    /**
     * Show a role's detail page.
     *
     * @param  Role  $role  The role model instance.
     * @return Response The HTTP response.
     */
    public function show(Role $role): Response
    {
        $groupMap = PermissionGroup::pluck('key', 'id')->toArray();

        return Inertia::render('admin/Roles/Edit', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::all()->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'route_name' => $permission->route_name,
                'group' => $groupMap[$permission->permission_group_id] ?? 'other',
            ]),
        ]);
    }

    /**
     * Show the role creation form.
     *
     * @return Response The HTTP response.
     */
    public function create(): Response
    {
        $groupMap = PermissionGroup::pluck('key', 'id')->toArray();

        return Inertia::render('admin/Roles/Create', [
            'permissions' => Permission::all()->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'route_name' => $permission->route_name,
                'group' => $groupMap[$permission->permission_group_id] ?? 'other',
            ]),
        ]);
    }

    /**
     * Create a new role.
     *
     * @param  StoreRoleRequest  $request  The incoming HTTP request.
     * @return RedirectResponse The HTTP response.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => $request->validated('name'),
            'slug' => Str::slug($request->validated('name')),
            'icon' => $request->validated('icon') ?: null,
        ]);
        $role->syncPermissions($request->validated('permissions'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol creado correctamente.']);

        return to_route('admin.roles');
    }

    /**
     * Show the role editing form.
     *
     * @param  Role  $role  The role model instance.
     * @return Response The HTTP response.
     */
    public function edit(Role $role): Response
    {
        $groupMap = PermissionGroup::pluck('key', 'id')->toArray();

        return Inertia::render('admin/Roles/Edit', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::all()->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'route_name' => $permission->route_name,
                'group' => $groupMap[$permission->permission_group_id] ?? 'other',
            ]),
        ]);
    }

    /**
     * Update a role.
     *
     * @param  UpdateRoleRequest  $request  The incoming HTTP request.
     * @param  Role  $role  The role model instance.
     * @return RedirectResponse The HTTP response.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role): void {
            $role->syncPermissions($request->validated('permissions'));
            $role->update([
                'name' => $request->validated('name'),
                'slug' => Str::slug($request->validated('name')),
                'icon' => $request->validated('icon') ?: null,
            ]);
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol actualizado correctamente.']);

        return to_route('admin.roles');
    }

    /**
     * Delete a role.
     *
     * @param  Role  $role  The role model instance.
     * @return RedirectResponse The HTTP response.
     */
    public function destroy(DeleteAdminRoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(fn () => $role->delete(), 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol eliminado correctamente.']);

        return to_route('admin.roles');
    }
}
