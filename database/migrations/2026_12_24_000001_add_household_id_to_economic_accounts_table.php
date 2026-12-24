<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow economic accounts to be scoped to a household as shared common accounts.
     *
     * A null household keeps the previous personal (owner-only) semantics; a set household
     * marks the account as a common account visible to every member of that household.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        Schema::table('economic_accounts', function (Blueprint $table) {
            $table->foreignUuid('household_id')->nullable()->after('user_id')
                ->references('id')->on('households')->cascadeOnDelete();

            $table->index(['household_id', 'archived_at'], 'economic_accounts_household_archived_index');
        });
    }

    /**
     * Remove the household scope from economic accounts.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        Schema::table('economic_accounts', function (Blueprint $table) {
            $table->dropIndex('economic_accounts_household_archived_index');
            $table->dropConstrainedForeignId('household_id');
        });
    }
};
