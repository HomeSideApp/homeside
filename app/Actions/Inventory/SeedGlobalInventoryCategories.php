<?php

namespace App\Actions\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\InventoryCategory;

/**
 * Seeds the platform-level default inventory categories shared by every household.
 *
 * The action is idempotent: it is safe to run from the consolidation migration
 * and from tests or maintenance commands without duplicating rows.
 */
final class SeedGlobalInventoryCategories
{
    public function execute(): void
    {
        foreach ($this->defaults() as $definition) {
            InventoryCategory::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                [
                    'translation_key' => $definition['translation_key'],
                    'name' => null,
                    'icon' => $definition['icon'],
                    'color' => $definition['color'],
                    'kind' => $definition['kind'],
                    'suggested_blocks' => $definition['suggested_blocks'],
                    'sort_order' => $definition['sort_order'],
                ],
            );
        }
    }

    /**
     * @return list<array{slug: string, translation_key: string, icon: string, color: string, kind: InventoryCategoryKind, suggested_blocks: list<string>, sort_order: int}>
     */
    public function defaults(): array
    {
        $objectBlocks = $this->suggestedBlocksForKind(InventoryCategoryKind::Object);
        $assetBlocks = $this->suggestedBlocksForKind(InventoryCategoryKind::Asset);

        return [
            ['slug' => 'tools', 'translation_key' => 'tools', 'icon' => 'Wrench', 'color' => '#F97316', 'kind' => InventoryCategoryKind::Object, 'suggested_blocks' => $objectBlocks, 'sort_order' => 1],
            ['slug' => 'appliances', 'translation_key' => 'appliances', 'icon' => 'Refrigerator', 'color' => '#3B82F6', 'kind' => InventoryCategoryKind::Asset, 'suggested_blocks' => $assetBlocks, 'sort_order' => 2],
            ['slug' => 'electronics', 'translation_key' => 'electronics', 'icon' => 'Laptop', 'color' => '#8B5CF6', 'kind' => InventoryCategoryKind::Asset, 'suggested_blocks' => $assetBlocks, 'sort_order' => 3],
            ['slug' => 'installations', 'translation_key' => 'installations', 'icon' => 'Building2', 'color' => '#64748B', 'kind' => InventoryCategoryKind::Asset, 'suggested_blocks' => $assetBlocks, 'sort_order' => 4],
            ['slug' => 'kitchenware', 'translation_key' => 'kitchenware', 'icon' => 'UtensilsCrossed', 'color' => '#EC4899', 'kind' => InventoryCategoryKind::Object, 'suggested_blocks' => $objectBlocks, 'sort_order' => 5],
            ['slug' => 'consumables', 'translation_key' => 'consumables', 'icon' => 'SprayCan', 'color' => '#10B981', 'kind' => InventoryCategoryKind::Consumable, 'suggested_blocks' => $this->suggestedBlocksForKind(InventoryCategoryKind::Consumable), 'sort_order' => 6],
            ['slug' => 'leisure', 'translation_key' => 'leisure', 'icon' => 'Gamepad2', 'color' => '#F59E0B', 'kind' => InventoryCategoryKind::Object, 'suggested_blocks' => $objectBlocks, 'sort_order' => 7],
            ['slug' => 'accessories', 'translation_key' => 'accessories', 'icon' => 'Puzzle', 'color' => '#06B6D4', 'kind' => InventoryCategoryKind::Accessory, 'suggested_blocks' => $this->suggestedBlocksForKind(InventoryCategoryKind::Accessory), 'sort_order' => 8],
            ['slug' => 'spares', 'translation_key' => 'spares', 'icon' => 'Cog', 'color' => '#94A3B8', 'kind' => InventoryCategoryKind::Spare, 'suggested_blocks' => $this->suggestedBlocksForKind(InventoryCategoryKind::Spare), 'sort_order' => 9],
        ];
    }

    /**
     * Suggested block keys mirrored from resources/js/lib/inventory.ts INVENTORY_SUGGESTED_BLOCKS.
     *
     * @return list<string>
     */
    public function suggestedBlocksForKind(InventoryCategoryKind $kind): array
    {
        return match ($kind) {
            InventoryCategoryKind::Object, InventoryCategoryKind::Asset => ['technical', 'acquisition', 'warranties', 'installation', 'maintenance', 'documents'],
            InventoryCategoryKind::Consumable => ['acquisition', 'restock', 'consumables', 'documents'],
            InventoryCategoryKind::Spare => ['acquisition', 'restock', 'consumables', 'components'],
            InventoryCategoryKind::Accessory => ['technical', 'acquisition', 'components', 'documents'],
        };
    }
}
