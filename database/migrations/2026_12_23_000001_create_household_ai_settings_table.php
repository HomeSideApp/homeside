<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_ai_settings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('household_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('use_own_ai')->default(false);
            $table->boolean('allow_cloud_tickets')->default(true);
            $table->timestamps();
        });

        // Households that already configured their own providers or module AI
        // configuration keep using them: opt them into own AI explicitly.
        $sources = ['ai_providers', 'module_ai_configurations'];

        if (Schema::hasColumn('ai_global_settings', 'household_id')) {
            $sources[] = 'ai_global_settings';
        }

        $householdIds = collect($sources)
            ->filter(fn (string $source): bool => Schema::hasColumn($source, 'household_id'))
            ->flatMap(fn (string $source) => DB::table($source)->whereNotNull('household_id')->pluck('household_id'))
            ->filter()
            ->unique()
            ->values();

        if ($householdIds->isNotEmpty()) {
            $now = now();

            DB::table('household_ai_settings')->insert(
                $householdIds->map(fn (string $householdId): array => [
                    'id' => (string) Str::uuid(),
                    'household_id' => $householdId,
                    'use_own_ai' => true,
                    'allow_cloud_tickets' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('household_ai_settings');
    }
};
