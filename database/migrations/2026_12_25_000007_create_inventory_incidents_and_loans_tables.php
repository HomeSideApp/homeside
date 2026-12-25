<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_incidents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('occurred_at');
            $table->string('impact');
            $table->text('description')->nullable();
            $table->string('status')->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->unsignedBigInteger('cost_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->foreignUuid('economic_transaction_id')->nullable()->references('id')->on('economic_transactions')->nullOnDelete();
            $table->foreignUuid('reported_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'status'], 'inventory_incidents_item_status_index');
            $table->index(['inventory_item_id', 'occurred_at'], 'inventory_incidents_item_occurred_index');
        });

        Schema::create('inventory_loans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->references('id')->on('inventory_items')->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->foreignUuid('contact_id')->nullable()->references('id')->on('contacts')->nullOnDelete();
            $table->string('borrower_name');
            $table->timestamp('loaned_at');
            $table->timestamp('expected_return_at')->nullable();
            $table->decimal('returned_quantity', 10, 2)->default(0);
            $table->timestamp('returned_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'expected_return_at'], 'inventory_loans_item_return_index');
            $table->index(['inventory_item_id', 'returned_at'], 'inventory_loans_item_returned_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_loans');
        Schema::dropIfExists('inventory_incidents');
    }
};
