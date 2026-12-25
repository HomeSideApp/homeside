<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->references('id')->on('inventory_categories')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('code')->unique();
            $table->string('barcode')->nullable();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->string('unit')->default('unit');
            $table->string('condition')->default('good');
            $table->string('lifecycle_status')->default('active');
            $table->timestamp('archived_at')->nullable();
            $table->string('archive_reason')->nullable();
            $table->foreignUuid('replaced_by_item_id')->nullable()->references('id')->on('inventory_items')->nullOnDelete();
            $table->string('owner_type')->default('household');
            $table->foreignUuid('owner_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->json('tags')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('manufacturer_ref')->nullable();
            $table->date('manufactured_at')->nullable();
            $table->string('manufacturer_url')->nullable();
            $table->json('specs')->nullable();
            $table->date('acquired_at')->nullable();
            $table->unsignedBigInteger('purchase_price_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('supplier')->nullable();
            $table->string('acquisition_method')->nullable();
            $table->string('condition_at_acquisition')->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('commissioned_at')->nullable();
            $table->string('installer_name')->nullable();
            $table->unsignedBigInteger('installation_cost_minor')->nullable();
            $table->foreignUuid('installation_economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'lifecycle_status'], 'inventory_items_household_status_index');
            $table->index(['household_id', 'category_id'], 'inventory_items_household_category_index');
            $table->index(['household_id', 'archived_at'], 'inventory_items_household_archived_index');
            $table->index(['household_id', 'name'], 'inventory_items_household_name_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
