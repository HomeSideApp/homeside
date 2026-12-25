<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryDocumentKind;
use App\Models\Household;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryDocument>
 */
class InventoryDocumentFactory extends Factory
{
    protected $model = InventoryDocument::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'kind' => fake()->randomElement(InventoryDocumentKind::cases()),
            'title' => fake()->optional()->words(2, true),
            'disk' => 'local',
            'path' => 'inventory/'.Str::uuid()->toString().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 1048576),
            'uploaded_by' => null,
            'linked_document_type' => null,
            'linked_document_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
