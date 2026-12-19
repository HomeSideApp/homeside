<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Stable keys for the permission groups present before the i18n migration.
     *
     * @var array<string, string>
     */
    private array $groupKeys = [
        'Admin' => 'admin',
        'Contactos' => 'contacts',
        'Dashboard' => 'dashboard',
        'Economía' => 'economy',
        'Hogares' => 'households',
        'Job Monitoring' => 'job_monitoring',
        'Listas' => 'lists',
        'Productos' => 'products',
        'Recetas' => 'recipes',
        'Registrations' => 'registrations',
        'Saas' => 'saas',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permission_groups', function (Blueprint $table) {
            $table->string('key')->nullable();
        });

        DB::table('permission_groups')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function (object $group): void {
                $key = $this->groupKeys[$group->name] ?? Str::slug($group->name, '_');

                DB::table('permission_groups')
                    ->where('id', $group->id)
                    ->update(['key' => $key !== '' ? $key : $group->id]);
            });

        Schema::table('permission_groups', function (Blueprint $table) {
            $table->string('key')->nullable(false)->unique()->change();
        });

        Schema::table('permission_groups', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->unique('route_name');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->string('description')->nullable();
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropUnique(['route_name']);
        });

        Schema::table('permission_groups', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->string('description')->nullable();
        });

        $names = array_flip($this->groupKeys);

        DB::table('permission_groups')
            ->orderBy('id')
            ->get(['id', 'key'])
            ->each(function (object $group) use ($names): void {
                DB::table('permission_groups')
                    ->where('id', $group->id)
                    ->update(['name' => $names[$group->key] ?? $group->key]);
            });

        Schema::table('permission_groups', function (Blueprint $table) {
            $table->dropUnique(['key']);
        });

        Schema::table('permission_groups', function (Blueprint $table) {
            $table->dropColumn('key');
        });
    }
};
