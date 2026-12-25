<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateInventoryCategory;
use App\Actions\Inventory\DeleteInventoryCategory;
use App\Actions\Inventory\ListInventoryCategories;
use App\Actions\Inventory\UpdateInventoryCategory;
use App\Data\Inventory\InventoryCategoryData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\HouseholdMember;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryCategoryActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_create_list_update_and_delete_a_category(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $category = app(CreateInventoryCategory::class)->execute(
            $household,
            InventoryCategoryData::fromArray([
                'name' => 'Camping',
                'icon' => 'Tent',
                'color' => '#123456',
                'kind' => 'spare',
                'sort_order' => 5,
            ]),
            $user,
        );

        $this->assertSame('camping', $category->slug);
        $this->assertSame(InventoryCategoryKind::Spare, $category->kind);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'category.created', 'subject_id' => $category->id]);

        $this->makeCategory($household, ['name' => 'Other']);
        $this->makeItem($household, $user, ['category_id' => $category->id]);

        $listed = app(ListInventoryCategories::class)->execute($household)->keyBy('id');
        $this->assertSame(1, $listed[$category->id]->items_count);

        $updated = app(UpdateInventoryCategory::class)->execute($category, InventoryCategoryData::fromArray([
            'name' => 'Camping & Outdoor',
            'icon' => 'TentTree',
            'color' => '#654321',
            'kind' => 'object',
            'sort_order' => 2,
        ]), $user);
        $this->assertSame('Camping & Outdoor', $updated->name);
        $this->assertSame('camping-outdoor', $updated->slug);
        $this->assertSame(InventoryCategoryKind::Object, $updated->kind);

        $this->expectException(ValidationException::class);
        app(DeleteInventoryCategory::class)->execute($updated, $user);
    }

    public function test_delete_empty_category_and_reject_case_insensitive_duplicates(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $first = $this->makeCategory($household, ['name' => 'Garden']);
        $empty = app(CreateInventoryCategory::class)->execute(
            $household,
            InventoryCategoryData::fromArray(['name' => 'Toys']),
            $user,
        );

        try {
            app(CreateInventoryCategory::class)->execute(
                $household,
                InventoryCategoryData::fromArray(['name' => 'garden']),
                $user,
            );
            $this->fail('Duplicate category name should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }

        try {
            app(UpdateInventoryCategory::class)->execute($empty, InventoryCategoryData::fromArray([
                'name' => 'GARDEN',
            ]), $user);
            $this->fail('Duplicate update should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }

        app(DeleteInventoryCategory::class)->execute($empty, $user);
        $this->assertDatabaseMissing('inventory_categories', ['id' => $empty->id]);
        $this->assertDatabaseHas('inventory_categories', ['id' => $first->id]);
    }

    public function test_reader_cannot_write_categories(): void
    {
        [$household] = $this->makeInventoryHousehold();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);

        $this->expectException(AuthorizationException::class);
        app(CreateInventoryCategory::class)->execute(
            $household,
            InventoryCategoryData::fromArray(['name' => 'Blocked']),
            $reader->user,
        );
    }
}
