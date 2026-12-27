<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\InventoryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryCategory>
 */
class InventoryCategoryFactory extends Factory
{
    protected $model = InventoryCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word().' '.fake()->unique()->word());

        return [
            'translation_key' => null,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'icon' => 'Package',
            'color' => '#64748B',
            'kind' => fake()->randomElement(InventoryCategoryKind::cases()),
            'suggested_blocks' => null,
            'sort_order' => 0,
        ];
    }

    public function ofKind(InventoryCategoryKind $kind): static
    {
        return $this->state(fn (): array => ['kind' => $kind]);
    }
}
