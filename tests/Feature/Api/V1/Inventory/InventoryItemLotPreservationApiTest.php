<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Actions\Inventory\MoveInventoryItem;
use App\Data\Inventory\MoveInventoryItemData;
use Laravel\Sanctum\Sanctum;

class InventoryItemLotPreservationApiTest extends InventoryApiTestCase
{
    public function test_api_update_preserves_multiple_lots_until_primary_location_changes(): void
    {
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $locationA = $this->makeLocation($household, $user, $root, 'Sala');
        $locationB = $this->makeLocation($household, $user, $root, 'Trastero');
        $locationC = $this->makeLocation($household, $user, $root, 'Garaje');
        $item = $this->makeItem($household, $user, [
            'name' => 'Cables',
            'quantity' => 5,
            'location_id' => $locationA->id,
        ]);
        app(MoveInventoryItem::class)->execute($item, MoveInventoryItemData::fromArray([
            'location_id' => $locationB->id,
            'quantity' => 3,
        ]), $user);
        Sanctum::actingAs($user);

        $this->patchJson(route('api.v1.households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
        ])->assertOk()
            ->assertJsonPath('data.quantity', 5);

        $lots = collect($this->getJson(route('api.v1.households.inventory.items.show', [$household, $item]))->json('data.lots'))
            ->keyBy('location_id');
        $this->assertSame(2.0, (float) $lots[$locationA->id]['quantity']);
        $this->assertSame(3.0, (float) $lots[$locationB->id]['quantity']);

        $this->patchJson(route('api.v1.households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
            'quantity' => 6,
        ])->assertOk()
            ->assertJsonPath('data.quantity', 6);

        $lots = collect($this->getJson(route('api.v1.households.inventory.items.show', [$household, $item]))->json('data.lots'))
            ->keyBy('location_id');
        $this->assertSame(3.0, (float) $lots[$locationA->id]['quantity']);
        $this->assertSame(3.0, (float) $lots[$locationB->id]['quantity']);

        $this->patchJson(route('api.v1.households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
            'quantity' => 6,
            'location_id' => $locationC->id,
        ])->assertOk();

        $lots = collect($this->getJson(route('api.v1.households.inventory.items.show', [$household, $item]))->json('data.lots'));
        $this->assertCount(1, $lots);
        $this->assertSame($locationC->id, $lots->first()['location_id']);
        $this->assertSame(6.0, (float) $lots->first()['quantity']);
    }
}
