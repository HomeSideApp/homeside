<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add category, payment method, payer, payment state, private reimbursement and cycle columns.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        $table = 'economic_transactions';
        $hasCategory = Schema::hasColumn($table, 'category_id');
        $hasPaymentMethod = Schema::hasColumn($table, 'payment_method_id');
        $hasPaidBy = Schema::hasColumn($table, 'paid_by_member_id');
        $hasPaymentStatus = Schema::hasColumn($table, 'payment_status');
        $hasContactRelation = Schema::hasColumn($table, 'contact_relation');
        $hasReimbursable = Schema::hasColumn($table, 'reimbursable_amount_minor');
        $hasReimbursementStatus = Schema::hasColumn($table, 'reimbursement_status');
        $hasSettlementCycle = Schema::hasColumn($table, 'settlement_cycle_id');

        Schema::table($table, function (Blueprint $blueprint) use (
            $hasCategory,
            $hasPaymentMethod,
            $hasPaidBy,
            $hasPaymentStatus,
            $hasContactRelation,
            $hasReimbursable,
            $hasReimbursementStatus,
            $hasSettlementCycle,
        ) {
            if (! $hasCategory) {
                $blueprint->foreignUuid('category_id')->nullable()->after('currency')
                    ->references('id')->on('categories')->nullOnDelete();
            }
            if (! $hasPaymentMethod) {
                $blueprint->foreignUuid('payment_method_id')->nullable()->after('category_id')
                    ->references('id')->on('payment_methods')->nullOnDelete();
            }
            if (! $hasPaidBy) {
                $blueprint->foreignUuid('paid_by_member_id')->nullable()->after('payment_method_id')
                    ->references('id')->on('household_members')->nullOnDelete();
            }
            if (! $hasPaymentStatus) {
                $blueprint->string('payment_status')->default('paid')->after('paid_by_member_id');
            }
            if (! $hasContactRelation) {
                $blueprint->string('contact_relation')->nullable()->after('payment_status');
            }
            if (! $hasReimbursable) {
                $blueprint->unsignedBigInteger('reimbursable_amount_minor')->nullable()->after('contact_relation');
            }
            if (! $hasReimbursementStatus) {
                $blueprint->string('reimbursement_status')->nullable()->after('reimbursable_amount_minor');
            }
            if (! $hasSettlementCycle) {
                $blueprint->foreignUuid('settlement_cycle_id')->nullable()->after('reimbursement_status')
                    ->references('id')->on('settlement_cycles')->nullOnDelete();
            }
        });

        $indexes = [
            'economic_transactions_category_index' => ['category_id'],
            'economic_transactions_payment_method_index' => ['payment_method_id'],
            'economic_transactions_paid_by_index' => ['paid_by_member_id'],
            'economic_transactions_settlement_cycle_index' => ['settlement_cycle_id'],
            'economic_transactions_settlement_lookup_index' => ['household_id', 'scope', 'type'],
        ];

        foreach ($indexes as $name => $columns) {
            if (! Schema::hasIndex($table, $name)) {
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    /**
     * Remove the added transaction columns.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        $table = 'economic_transactions';

        foreach ([
            'economic_transactions_category_index',
            'economic_transactions_payment_method_index',
            'economic_transactions_paid_by_index',
            'economic_transactions_settlement_cycle_index',
            'economic_transactions_settlement_lookup_index',
        ] as $index) {
            if (Schema::hasIndex($table, $index)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($index));
            }
        }

        Schema::table($table, function (Blueprint $blueprint): void {
            foreach ([
                'category_id',
                'payment_method_id',
                'paid_by_member_id',
                'settlement_cycle_id',
            ] as $column) {
                if (Schema::hasColumn($blueprint->getTable(), $column)) {
                    $blueprint->dropConstrainedForeignId($column);
                }
            }
            $blueprint->dropColumn(array_values(array_filter([
                'payment_status',
                'contact_relation',
                'reimbursable_amount_minor',
                'reimbursement_status',
            ], fn (string $column): bool => Schema::hasColumn($blueprint->getTable(), $column))));
        });
    }
};
