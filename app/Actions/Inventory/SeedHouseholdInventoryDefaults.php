<?php

namespace App\Actions\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\InventoryLocation;
use App\Services\Inventory\InventoryCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the default inventory categories and the "home" root location for a household.
 *
 * The action is idempotent so it can be used both when a household is created
 * and by the backfill migration for existing households.
 */
final class SeedHouseholdInventoryDefaults
{
    public function __construct(
        private readonly InventoryCodeGenerator $codes,
    ) {}

    public function execute(Household $household): void
    {
        DB::transaction(function () use ($household): void {
            foreach ($this->categories() as $order => $definition) {
                InventoryCategory::query()->firstOrCreate(
                    [
                        'household_id' => $household->id,
                        'slug' => $definition['slug'],
                    ],
                    [
                        'name' => __($definition['name_key']),
                        'icon' => $definition['icon'],
                        'color' => $definition['color'],
                        'kind' => $definition['kind'],
                        'sort_order' => $order + 1,
                    ],
                );
            }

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

    /**
     * @return list<array{slug: string, name_key: string, icon: string, color: string, kind: InventoryCategoryKind}>
     */
    private function categories(): array
    {
        return [
            ['slug' => 'tools', 'name_key' => 'inventory.default_categories.tools', 'icon' => 'Wrench', 'color' => '#F97316', 'kind' => InventoryCategoryKind::Object],
            ['slug' => 'appliances', 'name_key' => 'inventory.default_categories.appliances', 'icon' => 'Refrigerator', 'color' => '#3B82F6', 'kind' => InventoryCategoryKind::Asset],
            ['slug' => 'electronics', 'name_key' => 'inventory.default_categories.electronics', 'icon' => 'Laptop', 'color' => '#8B5CF6', 'kind' => InventoryCategoryKind::Asset],
            ['slug' => 'installations', 'name_key' => 'inventory.default_categories.installations', 'icon' => 'Building2', 'color' => '#64748B', 'kind' => InventoryCategoryKind::Asset],
            ['slug' => 'kitchenware', 'name_key' => 'inventory.default_categories.kitchenware', 'icon' => 'UtensilsCrossed', 'color' => '#EC4899', 'kind' => InventoryCategoryKind::Object],
            ['slug' => 'consumables', 'name_key' => 'inventory.default_categories.consumables', 'icon' => 'SprayCan', 'color' => '#10B981', 'kind' => InventoryCategoryKind::Consumable],
            ['slug' => 'leisure', 'name_key' => 'inventory.default_categories.leisure', 'icon' => 'Gamepad2', 'color' => '#F59E0B', 'kind' => InventoryCategoryKind::Object],
            ['slug' => 'accessories', 'name_key' => 'inventory.default_categories.accessories', 'icon' => 'Puzzle', 'color' => '#06B6D4', 'kind' => InventoryCategoryKind::Accessory],
            ['slug' => 'spares', 'name_key' => 'inventory.default_categories.spares', 'icon' => 'Cog', 'color' => '#94A3B8', 'kind' => InventoryCategoryKind::Spare],
        ];
    }
}
