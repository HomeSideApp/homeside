<?php

namespace Tests\Feature\Inventory;

use App\Actions\Households\CreateHousehold;
use App\Actions\Inventory\SeedGlobalInventoryCategories;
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
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HouseholdInventoryDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SeedGlobalInventoryCategories::class)->execute();
    }

    public function test_create_household_seeds_only_the_root_location_and_categories_are_global(): void
    {
        App::setLocale('es-ES');

        $user = User::factory()->create();
        $household = app(CreateHousehold::class)->execute(
            CreateHouseholdData::fromArray(['name' => 'Casa Azul']),
            $user,
        );

        $this->assertFalse(Schema::hasColumn('inventory_categories', 'household_id'));
        $this->assertSame(9, InventoryCategory::query()->count());

        $categories = InventoryCategory::query()->orderBy('sort_order')->get();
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
        $this->assertNull($bySlug['tools']->name);
        $this->assertSame('tools', $bySlug['tools']->translation_key);
        $this->assertSame('Herramientas', $bySlug['tools']->localizedName());
        $this->assertSame('Electrodomésticos', $bySlug['appliances']->localizedName('es-ES'));
        $this->assertSame(InventoryCategoryKind::Object, $bySlug['tools']->kind);
        $this->assertSame(InventoryCategoryKind::Asset, $bySlug['appliances']->kind);
        $this->assertSame(InventoryCategoryKind::Consumable, $bySlug['consumables']->kind);
        $this->assertSame(InventoryCategoryKind::Accessory, $bySlug['accessories']->kind);
        $this->assertSame(InventoryCategoryKind::Spare, $bySlug['spares']->kind);
        $this->assertSame([
            'technical',
            'acquisition',
            'warranties',
            'installation',
            'maintenance',
            'documents',
        ], $bySlug['tools']->suggested_blocks);
        $this->assertSame(
            ['acquisition', 'restock', 'consumables', 'documents'],
            $bySlug['consumables']->suggested_blocks,
        );
        $this->assertSame(
            ['acquisition', 'restock', 'consumables', 'components'],
            $bySlug['spares']->suggested_blocks,
        );
        $this->assertSame(
            ['technical', 'acquisition', 'components', 'documents'],
            $bySlug['accessories']->suggested_blocks,
        );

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

    public function test_global_category_seeding_is_idempotent_and_localizes_names(): void
    {
        App::setLocale('en-US');
        $action = app(SeedGlobalInventoryCategories::class);
        $action->execute();
        $action->execute();

        $this->assertSame(9, InventoryCategory::query()->count());
        $this->assertSame('Tools', InventoryCategory::query()->where('slug', 'tools')->firstOrFail()->localizedName('en-US'));
        $this->assertSame('Herramientas', InventoryCategory::query()->where('slug', 'tools')->firstOrFail()->localizedName('es-ES'));
        $this->assertSame('Consumables and cleaning', InventoryCategory::query()->where('slug', 'consumables')->firstOrFail()->localizedName('en-US'));
        $this->assertSame('Consumibles y limpieza', InventoryCategory::query()->where('slug', 'consumables')->firstOrFail()->localizedName('es-ES'));
    }

    public function test_household_defaults_action_is_idempotent_and_only_creates_the_root_location(): void
    {
        $household = Household::factory()->create(['name' => 'Backfill Home']);
        $action = app(SeedHouseholdInventoryDefaults::class);

        $action->execute($household);
        $action->execute($household);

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
