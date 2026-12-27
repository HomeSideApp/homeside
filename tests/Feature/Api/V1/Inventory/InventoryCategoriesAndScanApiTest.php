<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\InventoryCategory;
use App\Models\InventoryItemUnit;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

class InventoryCategoriesAndScanApiTest extends InventoryApiTestCase
{
    public function test_categories_index_is_read_only_and_reports_usage_counts(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($user);

        $this->assertFalse(Route::has('api.v1.households.inventory.categories.store'));
        $this->assertFalse(Route::has('api.v1.households.inventory.categories.update'));
        $this->assertFalse(Route::has('api.v1.households.inventory.categories.destroy'));

        $category = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();
        $this->makeItem($household, $user, ['name' => 'Martillo', 'category_id' => $category->id]);

        $listed = $this->getJson(route('api.v1.households.inventory.categories.index', $household))->assertOk();
        $entry = collect($listed->json('data'))->firstWhere('id', $category->id);
        $this->assertNotNull($entry);
        $this->assertSame(1, $entry['items_count']);
        $this->assertSame('Tools', $entry['name']);
    }

    public function test_scan_resolves_items_locations_units_and_errors(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, [
            'name' => 'Bici',
            'quantity' => 1,
            'barcode' => '8412345678905',
        ]);
        $unit = InventoryItemUnit::factory()->forItem($item)->create(['qr_code' => $item->code.'-01']);
        [$otherHousehold, $otherUser] = $this->makeAdminInventoryHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser, ['name' => 'Ajena']);
        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => $item->code]))
            ->assertOk()
            ->assertJsonPath('data.type', 'item')
            ->assertJsonPath('data.id', $item->id)
            ->assertJsonPath('data.name', 'Bici')
            ->assertJsonPath('data.qr_payload', 'homeside://inv/'.$item->code)
            ->assertJsonPath('data.item.id', $item->id);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => '8412345678905']))
            ->assertOk()->assertJsonPath('data.id', $item->id);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => 'homeside://inv/'.$item->code]))
            ->assertOk()->assertJsonPath('data.id', $item->id);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => $unit->qr_code]))
            ->assertOk()->assertJsonPath('data.id', $item->id);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => $root->qr_code]))
            ->assertOk()
            ->assertJsonPath('data.type', 'location')
            ->assertJsonPath('data.id', $root->id)
            ->assertJsonPath('data.location.id', $root->id);

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => 'UNKNOWN']))
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');

        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => $foreignItem->code]))
            ->assertNotFound();

        $this->getJson(route('api.v1.households.inventory.scan', $household))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('code');
    }
}
