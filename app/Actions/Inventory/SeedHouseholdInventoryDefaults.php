<?php

namespace App\Actions\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryLocation;
use App\Services\Inventory\InventoryCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the "home" root location for a household.
 *
 * Inventory categories are platform-level and shared globally; this action only
 * creates the household root location. The action is idempotent so it can be
 * used both when a household is created and by the backfill migration for
 * existing households.
 */
final class SeedHouseholdInventoryDefaults
{
    public function __construct(
        private readonly InventoryCodeGenerator $codes,
    ) {}

    public function execute(Household $household): void
    {
        DB::transaction(function () use ($household): void {
            $rootExists = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->whereNull('parent_id')
                ->where('type', InventoryLocationType::Home)
                ->exists();

            if ($rootExists) {
                return;
            }

            $id = (string) Str::uuid();
            $name = trim($household->name);

            $root = new InventoryLocation([
                'household_id' => $household->id,
                'parent_id' => null,
                'name' => $name !== '' ? $name : 'Vivienda',
                'type' => InventoryLocationType::Home,
                'path' => '/'.$id.'/',
                'depth' => 0,
                'qr_code' => $this->codes->nextLocationCode($household->id, InventoryLocationType::Home),
                'sort_order' => 0,
                'created_by' => $household->created_by,
            ]);
            $root->id = $id;
            $root->save();
        });
    }
}
