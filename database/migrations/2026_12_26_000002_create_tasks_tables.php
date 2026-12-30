<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('kind')->default('task');
            $table->string('routine_mode')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('priority')->default('normal');
            $table->string('state')->default('pending');
            $table->date('due_date')->nullable();
            $table->time('due_time')->nullable();
            $table->foreignUuid('assigned_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->string('execution_mode')->default('sequential');
            $table->string('recurrence_mode')->nullable();
            $table->string('recurrence_frequency')->nullable();
            $table->unsignedSmallInteger('recurrence_interval')->nullable();
            $table->date('recurrence_starts_at')->nullable();
            $table->json('recurrence_weekdays')->nullable();
            $table->date('recurrence_ends_at')->nullable();
            $table->timestamp('recurrence_next_at')->nullable();
            $table->foreignUuid('inventory_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->references('id')->on('inventory_locations')->nullOnDelete();
            $table->string('maintenance_type')->nullable();
            $table->string('expected_measurement_label')->nullable();
            $table->string('expected_measurement_value')->nullable();
            $table->string('expected_measurement_unit')->nullable();
            $table->boolean('measurement_mandatory')->default(false);
            $table->foreignUuid('incident_id')->nullable()->references('id')->on('incidents')->nullOnDelete();
            $table->foreignUuid('professional_contact_id')->nullable()->references('id')->on('contacts')->nullOnDelete();
            $table->timestamp('appointment_at')->nullable();
            $table->unsignedBigInteger('budget_minor')->nullable();
            $table->unsignedBigInteger('material_cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->foreignUuid('template_id')->nullable()->references('id')->on('task_templates')->nullOnDelete();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignUuid('created_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->string('legacy_source_type', 64)->nullable();
            $table->uuid('legacy_source_id')->nullable();
            $table->timestamps();

            $table->unique(['legacy_source_type', 'legacy_source_id'], 'tasks_legacy_source_unique');
            $table->index(['household_id', 'state'], 'tasks_household_state_index');
            $table->index(['household_id', 'kind'], 'tasks_household_kind_index');
            $table->index(['household_id', 'due_date'], 'tasks_household_due_index');
            $table->index(['household_id', 'category'], 'tasks_household_category_index');
            $table->index(['household_id', 'assigned_member_id'], 'tasks_household_assignee_index');
            $table->index(['inventory_item_id', 'state'], 'tasks_inventory_state_index');
            $table->index(['incident_id'], 'tasks_incident_index');
        });

        Schema::create('incident_task', function (Blueprint $table): void {
            $table->foreignUuid('incident_id')->references('id')->on('incidents')->cascadeOnDelete();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['incident_id', 'task_id']);
        });

        Schema::create('task_checklist_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->foreignUuid('assigned_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->foreignUuid('completed_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->index(['task_id', 'position'], 'task_checklist_steps_task_position_index');
        });

        Schema::create('task_rotations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreignUuid('next_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->unique('task_id', 'task_rotations_task_unique');
        });

        Schema::create('task_rotation_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_rotation_id')->references('id')->on('task_rotations')->cascadeOnDelete();
            $table->foreignUuid('household_member_id')->references('id')->on('household_members')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['task_rotation_id', 'household_member_id'], 'task_rotation_members_unique');
            $table->index(['task_rotation_id', 'position'], 'task_rotation_members_position_index');
        });

        Schema::create('task_materials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->string('name');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'position'], 'task_materials_task_position_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_materials');
        Schema::dropIfExists('task_rotation_members');
        Schema::dropIfExists('task_rotations');
        Schema::dropIfExists('task_checklist_steps');
        Schema::dropIfExists('incident_task');
        Schema::dropIfExists('tasks');
    }
};
