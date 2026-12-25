<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryLocation;
use Laravel\Sanctum\Sanctum;

class InventoryLocationsApiTest extends InventoryApiTestCase
{
    public function test_locations_index_show_and_qr_payloads(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Salón', InventoryLocationType::Room, ['capacity_slots' => 4]);
        $this->makeItem($household, $user, ['name' => 'Mando', 'quantity' => 1, 'location_id' => $room->id]);
        Sanctum::actingAs($user);

        $index = $this->getJson(route('api.v1.households.inventory.locations.index', $household))
            ->assertOk()
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.children.0.id', $room->id)
            ->assertJsonPath('data.0.children.0.breadcrumb_names', [$household->name, 'Salón'])
            ->assertJsonPath('data.0.children.0.items_count', 1)
            ->assertJsonPath('data.0.qr_payload', 'homeside://loc/'.$root->qr_code);

        $this->assertNotNull($index->json('data.0.qr_url'));
        $this->assertNotNull($index->json('data.0.children.0.qr_url'));

        $this->getJson(route('api.v1.households.inventory.locations.show', [$household, $room]))
            ->assertOk()
            ->assertJsonPath('data.id', $room->id)
            ->assertJsonPath('data.contents_summary.items_count', 1)
            ->assertJsonPath('data.breadcrumb_names', [$household->name, 'Salón']);

        $this->getJson(route('api.v1.households.inventory.locations.qr', [$household, $room]))
            ->assertOk()
            ->assertJsonPath('data.type', 'location')
            ->assertJsonPath('data.code', $room->qr_code)
            ->assertJsonPath('data.payload', 'homeside://loc/'.$room->qr_code);
    }

    public function test_location_crud_and_validation_errors(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($user);

        $created = $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Garaje',
            'type' => 'garage',
            'capacity_slots' => 6,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Garaje')
            ->assertJsonPath('data.parent_id', $root->id)
            ->assertJsonPath('data.depth', 1)
            ->assertJsonPath('data.qr_payload', 'homeside://loc/'.$this->lastLocationCode($household, 'Garaje'));

        $locationId = $created->json('data.id');
        $this->assertStringStartsWith('LOC-GAR-', (string) $created->json('data.qr_code'));

        $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'garaje',
            'type' => 'garage',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('name');

        $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Otro hogar',
            'type' => 'home',
        ])->assertStatus(422)->assertJsonValidationErrors('type');

        $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Personalizado',
            'type' => 'custom',
        ])->assertStatus(422)->assertJsonValidationErrors('custom_type');

        $this->putJson(route('api.v1.households.inventory.locations.update', [$household, $locationId]), [
            'name' => 'Garaje nuevo',
            'type' => 'garage',
            'capacity_slots' => 8,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Garaje nuevo')
            ->assertJsonPath('data.capacity_slots', 8);

        $this->deleteJson(route('api.v1.households.inventory.locations.destroy', [$household, $locationId]))
            ->assertNoContent();
        $this->assertDatabaseMissing('inventory_locations', ['id' => $locationId]);
    }

    public function test_location_delete_and_move_guards(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $roomA = $this->makeLocation($household, $user, $root, 'Sala A');
        $shelf = $this->makeLocation($household, $user, $roomA, 'Estante');
        $roomB = $this->makeLocation($household, $user, $root, 'Sala B');
        Sanctum::actingAs($user);

        $this->deleteJson(route('api.v1.households.inventory.locations.destroy', [$household, $root]))
            ->assertStatus(422)->assertJsonValidationErrors('location');
        $this->deleteJson(route('api.v1.households.inventory.locations.destroy', [$household, $roomA]))
            ->assertStatus(422)->assertJsonValidationErrors('location');

        $this->postJson(route('api.v1.households.inventory.locations.move', [$household, $roomA]), [
            'parent_id' => $shelf->id,
        ])->assertStatus(422)->assertJsonValidationErrors('parent_id');

        $this->postJson(route('api.v1.households.inventory.locations.move', [$household, $roomA]), [
            'parent_id' => $roomB->id,
        ])->assertOk()
            ->assertJsonPath('data.parent_id', $roomB->id)
            ->assertJsonPath('data.depth', 2);

        $this->assertSame($roomB->path.$roomA->id.'/'.$shelf->id.'/', InventoryLocation::query()->findOrFail($shelf->id)->path);
    }

    public function test_assign_items_to_location_via_move_endpoint(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Trastero');
        $item = $this->makeItem($household, $user, ['name' => 'Tornillos', 'quantity' => 4]);
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.inventory.move', $household), [
            'location_id' => $room->id,
            'items' => [['item_id' => $item->id, 'quantity' => 2]],
            'notes' => 'Parcial',
        ])->assertOk()
            ->assertJsonPath('data.0.id', $item->id)
            ->assertJsonPath('data.0.lots.0.location_id', $room->id)
            ->assertJsonPath('data.0.lots.0.quantity', 2);

        $this->postJson(route('api.v1.households.inventory.move', $household), [
            'location_id' => $room->id,
            'items' => [['item_id' => $item->id, 'quantity' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.quantity');

        $this->postJson(route('api.v1.households.inventory.move', $household), [
            'items' => [['item_id' => $item->id]],
        ])->assertStatus(422)->assertJsonValidationErrors('location_id');

        $this->postJson(route('api.v1.households.inventory.move', $household), [
            'location_id' => $root->id,
            'items' => [['item_id' => $item->id]],
        ])->assertOk()
            ->assertJsonPath('data.0.lots.0.quantity', 4);
    }

    private function lastLocationCode(Household $household, string $name): string
    {
        return (string) InventoryLocation::query()
            ->where('household_id', $household->id)
            ->where('name', $name)
            ->value('qr_code');
    }
}
