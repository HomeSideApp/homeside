<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\InventoryItemUnit;
use Laravel\Sanctum\Sanctum;

class InventoryCategoriesAndScanApiTest extends InventoryApiTestCase
{
    public function test_categories_crud_and_usage_counts(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.households.inventory.categories.index', $household))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'icon', 'color', 'kind', 'items_count']]]);

        $created = $this->postJson(route('api.v1.households.inventory.categories.store', $household), [
            'name' => 'Camping',
            'icon' => 'Tent',
            'color' => '#123456',
            'kind' => 'spare',
            'sort_order' => 5,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Camping')
            ->assertJsonPath('data.slug', 'camping')
            ->assertJsonPath('data.kind', 'spare');

        $categoryId = $created->json('data.id');
        $this->makeItem($household, $user, ['name' => 'Tienda', 'category_id' => $categoryId]);

        $this->postJson(route('api.v1.households.inventory.categories.store', $household), [
            'name' => 'camping',
        ])->assertStatus(422)->assertJsonValidationErrors('name');

        $this->putJson(route('api.v1.households.inventory.categories.update', [$household, $categoryId]), [
            'name' => 'Camping & Outdoor',
            'kind' => 'object',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Camping & Outdoor')
            ->assertJsonPath('data.slug', 'camping-outdoor');

        $listed = $this->getJson(route('api.v1.households.inventory.categories.index', $household))->assertOk();
        $entry = collect($listed->json('data'))->firstWhere('id', $categoryId);
        $this->assertSame(1, $entry['items_count']);

        $this->deleteJson(route('api.v1.households.inventory.categories.destroy', [$household, $categoryId]))
            ->assertStatus(422)->assertJsonValidationErrors('category');

        $empty = $this->postJson(route('api.v1.households.inventory.categories.store', $household), [
            'name' => 'Vacía',
        ])->assertCreated();

        $this->deleteJson(route('api.v1.households.inventory.categories.destroy', [$household, $empty->json('data.id')]))
            ->assertNoContent();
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
