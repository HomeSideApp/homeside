<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_restock_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->unique()->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->decimal('min_quantity', 10, 2);
            $table->decimal('target_quantity', 10, 2)->nullable();
            $table->decimal('warning_threshold', 10, 2)->nullable();
            $table->foreignUuid('default_shopping_list_id')->nullable()->references('id')->on('shopping_lists')->nullOnDelete();
            $table->boolean('alerts_enabled')->default(true);
            $table->boolean('auto_add_to_shopping_list')->default(true);
            $table->timestamp('last_alerted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_restock_rules');
    }
};
