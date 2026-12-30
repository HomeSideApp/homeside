<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retire the legacy inventory maintenance/incident tables after the T1
     * backfill migration (2026_12_26_000006) preserved their data in the
     * household tasks domain. Inventory item photos remain on inventory_items.
     */
    public function up(): void
    {
        Schema::dropIfExists('inventory_maintenance_logs');
        Schema::dropIfExists('inventory_maintenance_tasks');
        Schema::dropIfExists('inventory_incidents');
    }

    public function down(): void
    {
        // Legacy tables are retired; rolling back re-creates them empty so the
        // previous schema shape exists without deleting migrated task data.
        Schema::create('inventory_maintenance_tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('name');
            $table->string('frequency');
            $table->unsignedSmallInteger('interval_value')->nullable();
            $table->string('interval_unit')->nullable();
            $table->timestamp('next_due_at')->nullable();
            $table->foreignUuid('responsible_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->unsignedSmallInteger('reminder_days_before')->default(7);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('inventory_maintenance_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->foreignUuid('maintenance_task_id')->nullable()->references('id')->on('inventory_maintenance_tasks')->nullOnDelete();
            $table->timestamp('completed_at');
            $table->foreignUuid('completed_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('inventory_incidents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('occurred_at');
            $table->string('impact');
            $table->text('description')->nullable();
            $table->string('status')->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->foreignUuid('reported_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });
    }
};
