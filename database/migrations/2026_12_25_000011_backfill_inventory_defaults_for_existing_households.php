<?php

use App\Actions\Inventory\SeedHouseholdInventoryDefaults;
use App\Models\Household;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_categories') || ! Schema::hasTable('inventory_locations')) {
            return;
        }

        $action = app(SeedHouseholdInventoryDefaults::class);

        DB::table('households')
            ->orderBy('id')
            ->pluck('id')
            ->each(function (mixed $householdId) use ($action): void {
                $household = Household::query()->find((string) $householdId);

                if ($household !== null) {
                    $action->execute($household);
                }
            });
    }

    public function down(): void
    {
        // Backfilled defaults may have been customised by households; rolling
        // back the schema drops the tables instead of deleting user data here.
    }
};
