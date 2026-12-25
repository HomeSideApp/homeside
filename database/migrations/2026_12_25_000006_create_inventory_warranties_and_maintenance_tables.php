<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_warranties', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('name');
            $table->string('provider')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->text('coverage_terms')->nullable();
            $table->unsignedSmallInteger('reminder_days_before')->default(30);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('document_id')->nullable()->references('id')->on('inventory_documents')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'expires_at'], 'inventory_warranties_item_expires_index');
        });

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

            $table->index(['inventory_item_id', 'next_due_at'], 'inventory_maintenance_tasks_item_due_index');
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

            $table->index(['inventory_item_id', 'completed_at'], 'inventory_maintenance_logs_item_completed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_maintenance_logs');
        Schema::dropIfExists('inventory_maintenance_tasks');
        Schema::dropIfExists('inventory_warranties');
    }
};
