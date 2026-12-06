<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The status column stays a free string: the new terminal states are values, not a
     * database constraint, so no data has to move and no type changes. What does change is
     * the comment that documents the lifecycle, which must list the states the analyzer can
     * now produce — `ocr_empty`, `ai_unavailable` and `consent_required`.
     *
     * SQLite has no column comments and silently drops the modifier, so the migration guards
     * the driver explicitly instead of relying on that: `migrate:fresh` must stay green on
     * both.
     */
    public function up(): void
    {
        if (! $this->supportsColumnComments()) {
            return;
        }

        Schema::table('economic_imports', function (Blueprint $table): void {
            $table->string('status')
                ->comment('pending|processing|ready_for_review|ocr_empty|ai_unavailable|consent_required|failed|confirmed|discarded')
                ->change();
        });
    }

    public function down(): void
    {
        if (! $this->supportsColumnComments()) {
            return;
        }

        Schema::table('economic_imports', function (Blueprint $table): void {
            $table->string('status')
                ->comment('pending|processing|ready_for_review|failed|confirmed|discarded')
                ->change();
        });
    }

    /**
     * Whether the active connection can store a column comment.
     */
    private function supportsColumnComments(): bool
    {
        return Schema::getConnection()->getDriverName() !== 'sqlite';
    }
};
