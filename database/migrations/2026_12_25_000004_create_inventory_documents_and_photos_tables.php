<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('kind');
            $table->string('title')->nullable();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignUuid('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('linked_document_type')->nullable();
            $table->uuid('linked_document_id')->nullable();
            $table->timestamps();

            $table->index(['inventory_item_id', 'kind'], 'inventory_documents_item_kind_index');
            $table->index(['linked_document_type', 'linked_document_id'], 'inventory_documents_linked_index');
        });

        Schema::create('inventory_item_photos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->foreignUuid('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'sort_order'], 'inventory_item_photos_item_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_item_photos');
        Schema::dropIfExists('inventory_documents');
    }
};
