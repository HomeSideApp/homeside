<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_activity_log', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('subject_type')->nullable();
            $table->uuid('subject_id')->nullable();
            $table->foreignUuid('actor_id')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id'], 'inventory_activity_subject_index');
            $table->index(['household_id', 'created_at'], 'inventory_activity_household_created_index');
        });

        Schema::create('inventory_alert_dispatches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('alert_key')->unique();
            $table->timestamp('dispatched_at');

            $table->index(['household_id', 'dispatched_at'], 'inventory_alert_dispatches_household_dispatched_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_alert_dispatches');
        Schema::dropIfExists('inventory_activity_log');
    }
};
