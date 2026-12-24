<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preserve participant history when a household member is removed.
     *
     * Existing member participants get their member display name snapshotted first, then the
     * foreign key becomes nullable with nullOnDelete so deleting a membership no longer cascades
     * away the historical split rows.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        DB::table('economic_transaction_participants as participant')
            ->join('household_members as member', 'member.id', '=', 'participant.household_member_id')
            ->join('users as user', 'user.id', '=', 'member.user_id')
            ->whereNull('participant.display_name')
            ->update(['participant.display_name' => DB::raw('LEFT(user.name, 120)')]);

        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->dropForeign(['household_member_id']);
        });

        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->foreign('household_member_id')
                ->references('id')->on('household_members')
                ->nullOnDelete();
        });
    }

    /**
     * Restore the cascading participant foreign key.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->dropForeign(['household_member_id']);
        });

        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->foreign('household_member_id')
                ->references('id')->on('household_members')
                ->cascadeOnDelete();
        });
    }
};
