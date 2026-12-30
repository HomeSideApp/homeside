<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('households') || ! Schema::hasTable('household_modules')) {
            return;
        }

        $now = now();

        DB::table('households')
            ->orderBy('id')
            ->pluck('id')
            ->each(function (mixed $householdId) use ($now): void {
                DB::table('household_modules')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'household_id' => (string) $householdId,
                    'module' => 'tasks',
                    'enabled' => true,
                    'settings' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        // Existing household module preferences are user data; the schema
        // rollback removes the module table contents instead of deleting here.
    }
};
