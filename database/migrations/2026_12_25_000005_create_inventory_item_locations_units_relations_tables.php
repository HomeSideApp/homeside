<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_item_locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->foreignUuid('location_id')->references('id')->on('inventory_locations')->cascadeOnDelete();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['inventory_item_id', 'location_id'], 'inventory_item_locations_item_location_unique');
        });

        Schema::create('inventory_item_units', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->foreignUuid('location_id')->nullable()->references('id')->on('inventory_locations')->nullOnDelete();
            $table->string('qr_code')->unique();
            $table->string('serial_number')->nullable();
            $table->string('condition')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['inventory_item_id', 'location_id'], 'inventory_item_units_item_location_index');
        });

        Schema::create('inventory_item_relations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->foreignUuid('related_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('type');
            $table->decimal('quantity', 10, 2)->nullable();
            $table->unsignedInteger('replacement_interval_days')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['inventory_item_id', 'type'], 'inventory_item_relations_item_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_item_relations');
        Schema::dropIfExists('inventory_item_units');
        Schema::dropIfExists('inventory_item_locations');
    }
};
