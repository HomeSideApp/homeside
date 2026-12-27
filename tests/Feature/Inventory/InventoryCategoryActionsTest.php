<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateInventoryCategory;
use App\Actions\Inventory\DeleteInventoryCategory;
use App\Actions\Inventory\ListInventoryCategories;
use App\Actions\Inventory\SeedGlobalInventoryCategories;
use App\Actions\Inventory\UpdateInventoryCategory;
use App\Data\Inventory\InventoryCategoryData;
use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\InventoryCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryCategoryActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SeedGlobalInventoryCategories::class)->execute();
    }

    public function test_create_list_update_and_delete_a_global_category(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $category = app(CreateInventoryCategory::class)->execute(
            InventoryCategoryData::fromArray([
                'name' => 'Camping',
                'icon' => 'Tent',
                'color' => '#123456',
                'kind' => 'spare',
                'sort_order' => 11,
                'suggested_blocks' => ['acquisition', 'components'],
            ]),
        );

        $this->assertSame('camping', $category->slug);
        $this->assertSame(InventoryCategoryKind::Spare, $category->kind);
        $this->assertSame(['acquisition', 'components'], $category->suggested_blocks);
        $this->assertSame(10, InventoryCategory::query()->count());

        $this->makeCategory($household, ['name' => 'Other', 'slug' => 'other', 'sort_order' => 12]);
        $this->makeItem($household, $user, ['category_id' => $category->id]);

        $listed = app(ListInventoryCategories::class)->execute()->keyBy('id');
        $this->assertSame(1, $listed[$category->id]->items_count);

        $updated = app(UpdateInventoryCategory::class)->execute($category, InventoryCategoryData::fromArray([
            'name' => 'Camping & Outdoor',
            'icon' => 'TentTree',
            'color' => '#654321',
            'kind' => 'object',
            'sort_order' => 2,
            'suggested_blocks' => ['technical', 'documents'],
        ]));
        $this->assertSame('Camping & Outdoor', $updated->name);
        $this->assertSame('camping-outdoor', $updated->slug);
        $this->assertSame(InventoryCategoryKind::Object, $updated->kind);
        $this->assertSame(['technical', 'documents'], $updated->suggested_blocks);

        try {
            app(DeleteInventoryCategory::class)->execute($updated);
            $this->fail('Category in use should not be deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category', $exception->errors());
        }
    }

    public function test_delete_empty_category_and_reject_case_insensitive_duplicates(): void
    {
        [$household] = $this->makeInventoryHousehold();
        $first = $this->makeCategory($household, ['name' => 'Garden', 'slug' => 'garden']);
        $empty = app(CreateInventoryCategory::class)->execute(
            InventoryCategoryData::fromArray(['name' => 'Toys']),
        );

        try {
            app(CreateInventoryCategory::class)->execute(
                InventoryCategoryData::fromArray(['name' => 'garden']),
            );
            $this->fail('Duplicate category name should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }

        try {
            app(UpdateInventoryCategory::class)->execute($empty, InventoryCategoryData::fromArray([
                'name' => 'GARDEN',
            ]));
            $this->fail('Duplicate update should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }

        app(DeleteInventoryCategory::class)->execute($empty);
        $this->assertDatabaseMissing('inventory_categories', ['id' => $empty->id]);
        $this->assertDatabaseHas('inventory_categories', ['id' => $first->id]);
    }

    public function test_editing_a_default_category_name_clears_translation_key_and_stores_custom_name(): void
    {
        $tools = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();

        $unchanged = app(UpdateInventoryCategory::class)->execute($tools, InventoryCategoryData::fromArray([
            'name' => $tools->localizedName(),
            'suggested_blocks' => ['technical', 'photos'],
        ]));
        $this->assertSame('tools', $unchanged->translation_key);
        $this->assertNull($unchanged->name);
        $this->assertSame(['technical', 'photos'], $unchanged->suggested_blocks);

        $customized = app(UpdateInventoryCategory::class)->execute($unchanged, InventoryCategoryData::fromArray([
            'name' => 'Herramientas de taller',
        ]));
        $this->assertNull($customized->translation_key);
        $this->assertSame('Herramientas de taller', $customized->name);
        $this->assertSame('herramientas-de-taller', $customized->slug);
        $this->assertSame('Herramientas de taller', $customized->localizedName('es-ES'));
        $this->assertSame('Herramientas de taller', $customized->localizedName('en-US'));
    }

    public function test_listing_orders_by_sort_order_then_localized_name_and_localizes_defaults(): void
    {
        app()->setLocale('es-ES');
        $categories = app(ListInventoryCategories::class)->execute();
        $this->assertCount(9, $categories);
        $this->assertSame('tools', $categories->first()->slug);
        $this->assertSame('Herramientas', $categories->first()->localizedName());

        app()->setLocale('en-US');
        $this->assertSame('Tools', $categories->first()->localizedName());
    }
}
