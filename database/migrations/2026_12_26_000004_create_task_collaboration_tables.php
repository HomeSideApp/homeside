<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_comments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('task_id')->nullable()->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreignUuid('incident_id')->nullable()->references('id')->on('incidents')->cascadeOnDelete();
            $table->foreignUuid('parent_id')->nullable()->references('id')->on('task_comments')->cascadeOnDelete();
            $table->foreignUuid('author_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['task_id', 'created_at'], 'task_comments_task_created_index');
            $table->index(['incident_id', 'created_at'], 'task_comments_incident_created_index');
            $table->index(['parent_id'], 'task_comments_parent_index');
        });

        Schema::create('task_documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->foreignUuid('occurrence_id')->nullable()->references('id')->on('task_occurrences')->nullOnDelete();
            $table->string('kind')->default('other');
            $table->string('title')->nullable();
            $table->string('disk')->default('local');
            $table->string('path')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignUuid('uploaded_by_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->string('linked_document_type')->nullable();
            $table->uuid('linked_document_id')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'kind'], 'task_documents_task_kind_index');
            $table->index(['occurrence_id'], 'task_documents_occurrence_index');
            $table->index(['linked_document_type', 'linked_document_id'], 'task_documents_linked_index');
        });

        Schema::create('task_reminder_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->references('id')->on('tasks')->cascadeOnDelete();
            $table->unsignedInteger('offset_minutes')->nullable();
            $table->timestamp('remind_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['task_id'], 'task_reminder_rules_task_index');
        });

        Schema::create('task_reminder_recipients', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_reminder_rule_id')->references('id')->on('task_reminder_rules')->cascadeOnDelete();
            $table->foreignUuid('household_member_id')->references('id')->on('household_members')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['task_reminder_rule_id', 'household_member_id'], 'task_reminder_recipients_unique');
        });

        Schema::create('task_reminder_dispatches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('task_reminder_rule_id')->references('id')->on('task_reminder_rules')->cascadeOnDelete();
            $table->foreignUuid('task_occurrence_id')->nullable()->references('id')->on('task_occurrences')->nullOnDelete();
            $table->string('alert_key');
            $table->timestamp('dispatched_at');
            $table->timestamps();

            $table->unique('alert_key', 'task_reminder_dispatches_alert_key_unique');
            $table->index(['task_reminder_rule_id', 'task_occurrence_id'], 'task_reminder_dispatches_rule_occurrence_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_reminder_dispatches');
        Schema::dropIfExists('task_reminder_recipients');
        Schema::dropIfExists('task_reminder_rules');
        Schema::dropIfExists('task_documents');
        Schema::dropIfExists('task_comments');
    }
};
