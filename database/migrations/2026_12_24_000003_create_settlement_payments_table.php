<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the settlement payments table.
     *
     * Rows are generated when a cycle closes and keep name snapshots so history survives a
     * member leaving or a contact being removed.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        Schema::create('settlement_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('settlement_cycle_id')->references('id')->on('settlement_cycles')->cascadeOnDelete();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->string('currency', 10);
            $table->foreignUuid('from_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->string('from_name');
            $table->foreignUuid('from_contact_id')->nullable()->references('id')->on('contacts')->nullOnDelete();
            $table->boolean('from_external')->default(false);
            $table->foreignUuid('to_member_id')->nullable()->references('id')->on('household_members')->nullOnDelete();
            $table->string('to_name');
            $table->foreignUuid('to_contact_id')->nullable()->references('id')->on('contacts')->nullOnDelete();
            $table->boolean('to_external')->default(false);
            $table->unsignedBigInteger('amount_minor');
            $table->string('status')->default('pending');
            $table->foreignUuid('marked_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('marked_at')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'status'], 'settlement_payments_household_status_index');
            $table->index(['settlement_cycle_id', 'status'], 'settlement_payments_cycle_status_index');
        });
    }

    /**
     * Drop the settlement payments table.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        Schema::dropIfExists('settlement_payments');
    }
};
