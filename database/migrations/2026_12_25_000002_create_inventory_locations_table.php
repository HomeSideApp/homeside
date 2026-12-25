<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('parent_id')->nullable()->references('id')->on('inventory_locations')->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('custom_type')->nullable();
            $table->string('path')->nullable();
            $table->unsignedInteger('depth')->default(0);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity_slots')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('qr_code')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'parent_id'], 'inventory_locations_household_parent_index');
            $table->index(['household_id', 'type'], 'inventory_locations_household_type_index');
            $table->unique(['household_id', 'parent_id', 'name'], 'inventory_locations_sibling_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_locations');
    }
};
