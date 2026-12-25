<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryItemPhoto>
 */
class InventoryItemPhotoFactory extends Factory
{
    protected $model = InventoryItemPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'disk' => 'local',
            'path' => 'inventory/'.Str::uuid()->toString().'.jpg',
            'sort_order' => 0,
            'is_primary' => false,
            'uploaded_by' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
