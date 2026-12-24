<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the settlement cycles table.
     *
     * A cycle groups every liquidable shared expense between two closes. Only one cycle per
     * household may stay open at a time; the settlement actions enforce that under row locks.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        Schema::create('settlement_cycles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->references('id')->on('households')->cascadeOnDelete();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignUuid('closed_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('close_reason')->nullable();
            $table->string('left_member_name')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'closed_at'], 'settlement_cycles_household_closed_index');
        });
    }

    /**
     * Drop the settlement cycles table.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        Schema::dropIfExists('settlement_cycles');
    }
};
