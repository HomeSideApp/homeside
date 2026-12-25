<?php

namespace Tests\Feature\Inventory;

use App\Actions\Households\CreateHousehold;
use App\Actions\Inventory\SeedHouseholdInventoryDefaults;
use App\Data\Households\CreateHouseholdData;
use App\Enums\Inventory\InventoryCategoryKind;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\InventoryLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class HouseholdInventoryDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_household_seeds_the_default_categories_and_root_location(): void
    {
        App::setLocale('es-ES');

        $user = User::factory()->create();
        $household = app(CreateHousehold::class)->execute(
            CreateHouseholdData::fromArray(['name' => 'Casa Azul']),
            $user,
        );

        $categories = InventoryCategory::query()
            ->where('household_id', $household->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(9, $categories);
        $this->assertSame([
            'tools',
            'appliances',
            'electronics',
            'installations',
            'kitchenware',
            'consumables',
            'leisure',
            'accessories',
            'spares',
        ], $categories->pluck('slug')->all());

        $bySlug = $categories->keyBy('slug');
        $this->assertSame('Herramientas', $bySlug['tools']->name);
        $this->assertSame(InventoryCategoryKind::Object, $bySlug['tools']->kind);
        $this->assertSame('Electrodomésticos', $bySlug['appliances']->name);
        $this->assertSame(InventoryCategoryKind::Asset, $bySlug['appliances']->kind);
        $this->assertSame(InventoryCategoryKind::Consumable, $bySlug['consumables']->kind);
        $this->assertSame(InventoryCategoryKind::Accessory, $bySlug['accessories']->kind);
        $this->assertSame(InventoryCategoryKind::Spare, $bySlug['spares']->kind);

        foreach ($categories as $category) {
            $this->assertNotEmpty($category->icon);
            $this->assertNotEmpty($category->color);
        }

        $root = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->where('type', InventoryLocationType::Home)
            ->firstOrFail();

        $this->assertSame('Casa Azul', $root->name);
        $this->assertSame(0, $root->depth);
        $this->assertSame('/'.$root->id.'/', $root->path);
        $this->assertMatchesRegularExpression('/^LOC-HOM-\d{2,}$/', $root->qr_code);
    }

    public function test_seeding_action_is_idempotent_and_uses_english_names_in_english(): void
    {
        App::setLocale('en-US');
        $household = Household::factory()->create(['name' => 'Backfill Home']);
        $action = app(SeedHouseholdInventoryDefaults::class);

        $this->assertSame(0, InventoryCategory::query()->where('household_id', $household->id)->count());

        $action->execute($household);
        $action->execute($household);

        $categories = InventoryCategory::query()->where('household_id', $household->id)->get();
        $this->assertCount(9, $categories);
        $this->assertSame('Tools', $categories->firstWhere('slug', 'tools')?->name);
        $this->assertSame('Consumables and cleaning', $categories->firstWhere('slug', 'consumables')?->name);

        $roots = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->where('type', InventoryLocationType::Home)
            ->get();
        $this->assertCount(1, $roots);
        $this->assertSame('Backfill Home', $roots->first()->name);
    }

    public function test_root_location_falls_back_to_vivienda_when_the_household_has_no_name(): void
    {
        $household = Household::factory()->create(['name' => '   ']);

        app(SeedHouseholdInventoryDefaults::class)->execute($household);

        $root = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->where('type', InventoryLocationType::Home)
            ->firstOrFail();

        $this->assertSame('Vivienda', $root->name);
    }
}
