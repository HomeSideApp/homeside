<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->string('kind')->default('object');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['household_id', 'slug']);
            $table->unique(['household_id', 'name']);
            $table->index(['household_id', 'sort_order'], 'inventory_categories_household_sort_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_categories');
    }
};
