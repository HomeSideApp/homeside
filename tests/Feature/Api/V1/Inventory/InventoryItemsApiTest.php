<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Actions\Inventory\ArchiveInventoryItem;
use App\Actions\Inventory\CreateInventoryLoan;
use App\Data\Inventory\CreateInventoryLoanData;
use App\Data\Inventory\InventoryArchiveData;
use App\Models\InventoryItem;
use App\Models\ListItem;
use App\Models\ShoppingList;
use Laravel\Sanctum\Sanctum;

class InventoryItemsApiTest extends InventoryApiTestCase
{
    public function test_items_index_filters_and_pagination(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Taller');
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        $drill = $this->makeItem($household, $user, [
            'name' => 'Taladro',
            'category_id' => $category->id,
            'quantity' => 2,
            'location_id' => $room->id,
        ]);
        $this->makeItem($household, $user, ['name' => 'Cable', 'quantity' => 3]);
        $archived = $this->makeItem($household, $user, ['name' => 'Viejo', 'quantity' => 1]);
        app(ArchiveInventoryItem::class)->execute($archived, InventoryArchiveData::fromArray([]), $user);
        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.households.inventory.items.index', $household))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'per_page' => 1,
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'search' => 'Taladro',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $drill->id);

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'category_id' => $category->id,
        ]))->assertOk()->assertJsonCount(1, 'data');

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'location_id' => $room->id,
        ]))->assertOk()->assertJsonCount(1, 'data');

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'lifecycle_status' => 'archived',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $archived->id);

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'lifecycle_status' => 'all',
        ]))->assertOk()->assertJsonCount(3, 'data');

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'lifecycle_status' => 'invalid',
        ]))->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('lifecycle_status');
    }

    public function test_item_create_show_and_update(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Garaje');
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        Sanctum::actingAs($user);

        $created = $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => 'Taladro percutor',
            'description' => '18V',
            'category_id' => $category->id,
            'quantity' => 3,
            'unit' => 'unit',
            'condition' => 'good',
            'location_id' => $room->id,
            'tags' => ['tools', 'garage'],
            'manufacturer' => 'Bosch',
            'purchase_price_minor' => 12000,
            'currency' => 'EUR',
            'notes' => 'Buen estado',
        ])->assertCreated()
            ->assertJsonPath('data.code', 'HS-INV-0001')
            ->assertJsonPath('data.name', 'Taladro percutor')
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.total_stock', 3)
            ->assertJsonPath('data.lots.0.location_id', $room->id)
            ->assertJsonPath('data.permissions.can_edit', true);

        $itemId = $created->json('data.id');

        $this->getJson(route('api.v1.households.inventory.items.show', [$household, $itemId]))
            ->assertOk()
            ->assertJsonPath('data.id', $itemId)
            ->assertJsonPath('data.warranties', [])
            ->assertJsonPath('data.units', [])
            ->assertJsonPath('data.restock_rule', null);

        $this->patchJson(route('api.v1.households.inventory.items.update', [$household, $itemId]), [
            'name' => 'Taladro actualizado',
            'quantity' => 4,
            'unit' => 'unit',
            'condition' => 'fair',
            'location_id' => $room->id,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Taladro actualizado')
            ->assertJsonPath('data.quantity', 4)
            ->assertJsonPath('data.lots.0.quantity', 4);

        $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => '',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('name');

        $this->assertSame(1, InventoryItem::query()->where('household_id', $household->id)->count());
    }

    public function test_item_move_individualize_archive_and_qr(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $room2 = $this->makeLocation($household, $user, $root, 'Trastero');
        $item = $this->makeItem($household, $user, ['name' => 'Bicicleta', 'quantity' => 4, 'location_id' => $room->id]);
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.inventory.items.move', [$household, $item]), [
            'location_id' => $room2->id,
            'quantity' => 2,
        ])->assertOk();

        $individualized = $this->postJson(route('api.v1.households.inventory.items.individualize', [$household, $item]), [
            'count' => 2,
            'serial_prefix' => 'SN',
            'location_id' => $room->id,
        ])->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.serial_number', 'SN-01')
            ->assertJsonPath('data.1.serial_number', 'SN-02')
            ->assertJsonPath('meta.item.units_count', 2)
            ->assertJsonPath('meta.item.quantity', 2);

        $this->assertStringStartsWith($item->code.'-', (string) $individualized->json('data.0.qr_code'));
        $this->assertNotNull($individualized->json('data.0.qr_url'));

        $this->postJson(route('api.v1.households.inventory.items.archive', [$household, $item]), [
            'reason' => 'end_of_life',
            'notes' => 'Ya no sirve',
        ])->assertOk()
            ->assertJsonPath('data.lifecycle_status', 'archived')
            ->assertJsonPath('data.archive_reason', 'end_of_life');

        $loaned = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 2]);
        app(CreateInventoryLoan::class)->execute($loaned, CreateInventoryLoanData::fromArray([
            'borrower_name' => 'Luis',
            'quantity' => 1,
        ]), $user);

        $this->postJson(route('api.v1.households.inventory.items.archive', [$household, $loaned]), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('item');

        $this->getJson(route('api.v1.households.inventory.items.qr', [$household, $loaned]))
            ->assertOk()
            ->assertJsonPath('data.type', 'item')
            ->assertJsonPath('data.code', $loaned->code)
            ->assertJsonPath('data.payload', 'homeside://inv/'.$loaned->code);
    }

    public function test_stock_adjustment_and_restock_rule_shopping_list_response(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Despensa');
        $list = ShoppingList::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'name' => 'Compra semanal',
        ]);
        $item = $this->makeItem($household, $user, [
            'name' => 'Papel higiénico',
            'quantity' => 5,
            'unit' => 'pack',
            'location_id' => $room->id,
        ]);
        Sanctum::actingAs($user);

        $this->putJson(route('api.v1.households.inventory.items.restock-rule.update', [$household, $item]), [
            'min_quantity' => 2,
            'target_quantity' => 10,
            'warning_threshold' => 3,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ])->assertOk()
            ->assertJsonPath('data.min_quantity', 2)
            ->assertJsonPath('data.default_shopping_list_id', $list->id);

        $adjusted = $this->postJson(route('api.v1.households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => -3,
            'reason' => 'Uso diario',
        ])->assertOk()
            ->assertJsonPath('data.total_stock', 2)
            ->assertJsonPath('adjustment.previous_total', 5)
            ->assertJsonPath('adjustment.new_total', 2)
            ->assertJsonPath('adjustment.low_stock', true)
            ->assertJsonPath('adjustment.added_to_list', true)
            ->assertJsonPath('adjustment.list_name', 'Compra semanal');

        $listItemId = $adjusted->json('adjustment.list_item_id');
        $this->assertNotNull($listItemId);
        $listItem = ListItem::query()->findOrFail($listItemId);
        $this->assertSame($item->id, $listItem->inventory_item_id);
        $this->assertSame('Papel higiénico', $listItem->custom_name);
        $this->assertSame(10.0, $listItem->quantity);

        $this->postJson(route('api.v1.households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => -1,
        ])->assertOk()
            ->assertJsonPath('adjustment.added_to_list', false)
            ->assertJsonPath('adjustment.list_item_id', $listItemId);

        $this->assertSame(1, ListItem::query()->where('list_id', $list->id)->where('inventory_item_id', $item->id)->count());

        $this->postJson(route('api.v1.households.inventory.items.stock', [$household, $item]), [
            'mode' => 'set',
            'quantity' => -1,
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        $this->assertSame(1.0, $item->fresh()->quantity);

        $this->postJson(route('api.v1.households.inventory.items.restock-rule.update', [$household, $item]), [
            'min_quantity' => 2,
            'default_shopping_list_id' => '00000000-0000-0000-0000-000000000000',
        ])->assertStatus(422)->assertJsonValidationErrors('default_shopping_list_id');

        $this->deleteJson(route('api.v1.households.inventory.items.restock-rule.destroy', [$household, $item]))
            ->assertNoContent();
        $this->assertDatabaseMissing('inventory_restock_rules', ['inventory_item_id' => $item->id]);
    }
}
