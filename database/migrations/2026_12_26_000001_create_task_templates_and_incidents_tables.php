<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('suggested_frequency')->nullable();
            $table->string('recurrence_frequency')->nullable();
            $table->unsignedSmallInteger('recurrence_interval')->nullable();
            $table->foreignUuid('created_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'name'], 'task_templates_household_name_index');
            $table->index(['household_id', 'category'], 'task_templates_household_category_index');
        });

        Schema::create('task_template_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('template_id')->references('id')->on('task_templates')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('kind')->default('task');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('priority')->nullable();
            $table->string('maintenance_type')->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->foreignUuid('inventory_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->references('id')->on('inventory_locations')->nullOnDelete();
            $table->foreignUuid('professional_contact_id')->nullable()->references('id')->on('contacts')->nullOnDelete();
            $table->json('steps')->nullable();
            $table->timestamps();

            $table->index(['template_id', 'position'], 'task_template_items_template_position_index');
        });

        Schema::create('incidents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('number', 16);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('detected_on');
            $table->string('severity');
            $table->string('operational_status');
            $table->string('status')->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignUuid('resolved_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->foreignUuid('inventory_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->foreignUuid('location_id')->nullable()->references('id')->on('inventory_locations')->nullOnDelete();
            $table->foreignUuid('created_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->string('legacy_source_type', 64)->nullable();
            $table->uuid('legacy_source_id')->nullable();
            $table->timestamps();

            $table->unique(['household_id', 'number'], 'incidents_household_number_unique');
            $table->unique(['legacy_source_type', 'legacy_source_id'], 'incidents_legacy_source_unique');
            $table->index(['household_id', 'status'], 'incidents_household_status_index');
            $table->index(['household_id', 'severity'], 'incidents_household_severity_index');
            $table->index(['inventory_item_id', 'status'], 'incidents_inventory_status_index');
        });

        Schema::create('incident_photos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('incident_id')->references('id')->on('incidents')->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignUuid('uploaded_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_id', 'sort_order'], 'incident_photos_incident_order_index');
        });

        Schema::create('incident_status_history', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('incident_id')->references('id')->on('incidents')->cascadeOnDelete();
            $table->string('operational_status')->nullable();
            $table->string('status')->nullable();
            $table->text('note')->nullable();
            $table->foreignUuid('changed_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_id', 'created_at'], 'incident_status_history_incident_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_status_history');
        Schema::dropIfExists('incident_photos');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('task_template_items');
        Schema::dropIfExists('task_templates');
    }
};
