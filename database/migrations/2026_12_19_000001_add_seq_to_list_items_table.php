<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give list items a deterministic insertion order.
     *
     * `list_items` has a random uuid primary key and no position column, so the
     * relation came back in whatever order the storage engine chose. The
     * sequence is assigned by MySQL in physical row order: existing rows
     * receive their values in that order, which is acceptable because there is
     * no recorded history to reconstruct. Other drivers are skipped because
     * adding an AUTO_INCREMENT column to an existing table is MySQL DDL.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            'ALTER TABLE `list_items` ADD COLUMN `seq` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ADD UNIQUE INDEX `list_items_seq_unique` (`seq`)'
        );
    }

    /**
     * Drop the insertion-order sequence column.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE `list_items` DROP INDEX `list_items_seq_unique`, DROP COLUMN `seq`');
    }
};
