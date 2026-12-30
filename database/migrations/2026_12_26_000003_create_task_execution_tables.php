<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_occurrences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->date('due_date');
            $table->time('due_time')->nullable();
            $table->date('original_due_date')->nullable();
            $table->time('original_due_time')->nullable();
            $table->string('status')->default('pending');
            $table->string('reschedule_scope')->nullable();
            $table->foreignUuid('assigned_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignUuid('completed_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->unsignedSmallInteger('real_duration_minutes')->nullable();
            $table->string('result')->nullable();
            $table->string('final_equipment_status')->nullable();
            $table->json('measurements')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('real_cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->foreignUuid('paid_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->string('legacy_source_type', 64)->nullable();
            $table->uuid('legacy_source_id')->nullable();
            $table->timestamps();

            $table->unique(['legacy_source_type', 'legacy_source_id'], 'task_occurrences_legacy_source_unique');
            $table->index(['household_id', 'status'], 'task_occurrences_household_status_index');
            $table->index(['task_id', 'due_date'], 'task_occurrences_task_due_index');
            $table->index(['household_id', 'due_date'], 'task_occurrences_household_due_index');
        });

        Schema::create('task_occurrence_photos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('occurrence_id')->references('id')->on('task_occurrences')->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignUuid('uploaded_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->index(['occurrence_id', 'sort_order'], 'task_occurrence_photos_occurrence_order_index');
        });

        Schema::create('task_occurrence_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('occurrence_id')->references('id')->on('task_occurrences')->cascadeOnDelete();
            $table->foreignUuid('checklist_step_id')->references('id')->on('task_checklist_steps')->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignUuid('completed_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->unique(['occurrence_id', 'checklist_step_id'], 'task_occurrence_steps_unique');
        });

        Schema::create('task_occurrence_materials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('occurrence_id')->references('id')->on('task_occurrences')->cascadeOnDelete();
            $table->foreignUuid('task_material_id')->nullable()->references('id')->on('task_materials')->nullOnDelete();
            $table->foreignUuid('inventory_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->string('name');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->timestamp('stock_discounted_at')->nullable();
            $table->timestamps();

            $table->index(['occurrence_id'], 'task_occurrence_materials_occurrence_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_occurrence_materials');
        Schema::dropIfExists('task_occurrence_steps');
        Schema::dropIfExists('task_occurrence_photos');
        Schema::dropIfExists('task_occurrences');
    }
};
