<?php

use App\Services\Tasks\BackfillTasksFromInventory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_maintenance_tasks')
            || ! Schema::hasTable('inventory_maintenance_logs')
            || ! Schema::hasTable('inventory_incidents')
            || ! Schema::hasTable('tasks')
            || ! Schema::hasTable('incidents')) {
            return;
        }

        app(BackfillTasksFromInventory::class)->execute();
    }

    public function down(): void
    {
        // Backfilled domain rows may already have been edited or linked by
        // households; schema rollback removes the tables without deleting data here.
    }
};
