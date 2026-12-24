<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flag variable participants of a mixed split.
     *
     * @return void This migration method does not return a value.
     */
    public function up(): void
    {
        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->boolean('is_variable')->default(false)->after('share_count');
        });
    }

    /**
     * Remove the mixed split variable flag.
     *
     * @return void This migration method does not return a value.
     */
    public function down(): void
    {
        Schema::table('economic_transaction_participants', function (Blueprint $table) {
            $table->dropColumn('is_variable');
        });
    }
};
