<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROUTE_NAME = 'households.lists.edit';

    /**
     * Remove the retired edit-list permission.
     *
     * Editing a list now happens inside the create/edit dialog on Mis Listas,
     * which talks to the update endpoint; there is no dedicated edit screen and
     * no route guarded by this permission anymore. Detach the row from every
     * role first, then delete only the permission carrying this route_name.
     */
    public function up(): void
    {
        $permissionIds = DB::table('permissions')
            ->where('route_name', self::ROUTE_NAME)
            ->pluck('id');

        if ($permissionIds->isEmpty()) {
            return;
        }

        DB::table('roles_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }

    /**
     * Intentionally a no-op: a rollback does not recreate the retired
     * permission or re-attach it to any role, because RolesAndPermissionsSeeder
     * no longer defines it either.
     */
    public function down(): void
    {
        // Nothing to restore; see the method docblock.
    }
};
