<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('list_items', 'inventory_item_id')) {
            Schema::table('list_items', function (Blueprint $table): void {
                $table->foreignUuid('inventory_item_id')
                    ->nullable()
                    ->after('product_id')
                    ->references('id')
                    ->on('inventory_items')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('list_items', 'inventory_item_id')) {
            Schema::table('list_items', function (Blueprint $table): void {
                $table->dropForeign(['inventory_item_id']);
                $table->dropColumn('inventory_item_id');
            });
        }
    }
};
