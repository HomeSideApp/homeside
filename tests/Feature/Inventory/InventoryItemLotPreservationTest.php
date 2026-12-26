<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\MoveInventoryItem;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\MoveInventoryItemData;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use Illuminate\Validation\ValidationException;

class InventoryItemLotPreservationTest extends InventoryWebTestCase
{
    /**
     * @return array{0: InventoryItem, 1: string, 2: string, 3: string}
     */
    private function makeMultiLotItem(): array
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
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
        $item->refresh();
        $this->assertSame(2.0, (float) $item->lots()->where('location_id', $locationA->id)->value('quantity'));
        $this->assertSame(3.0, (float) $item->lots()->where('location_id', $locationB->id)->value('quantity'));

        return [$item, $locationA->id, $locationB->id, $locationC->id];
    }

    public function test_web_update_keeps_multiple_lots_until_primary_location_changes(): void
    {
        [$item, $locationA, $locationB, $locationC] = $this->makeMultiLotItem();
        [$household, $user] = [$item->household, $item->household->members()->firstOrFail()->user];

        $this->actingAs($user)->put(route('households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $this->assertSame(5.0, (float) $item->refresh()->quantity);
        $this->assertSame(2.0, (float) InventoryItemLocation::query()->where('inventory_item_id', $item->id)->where('location_id', $locationA)->value('quantity'));
        $this->assertSame(3.0, (float) InventoryItemLocation::query()->where('inventory_item_id', $item->id)->where('location_id', $locationB)->value('quantity'));

        $this->actingAs($user)->put(route('households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
            'quantity' => 6,
            'location_id' => $locationA,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $this->assertSame(6.0, (float) $item->refresh()->quantity);
        $this->assertSame(3.0, (float) InventoryItemLocation::query()->where('inventory_item_id', $item->id)->where('location_id', $locationA)->value('quantity'));
        $this->assertSame(3.0, (float) InventoryItemLocation::query()->where('inventory_item_id', $item->id)->where('location_id', $locationB)->value('quantity'));

        $this->actingAs($user)->put(route('households.inventory.items.update', [$household, $item]), [
            'name' => 'Cables renombrados',
            'quantity' => 6,
            'location_id' => $locationC,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $this->assertSame(1, InventoryItemLocation::query()->where('inventory_item_id', $item->id)->count());
        $this->assertSame(6.0, (float) InventoryItemLocation::query()->where('inventory_item_id', $item->id)->where('location_id', $locationC)->value('quantity'));
    }

    public function test_action_rejects_lowering_quantity_below_multi_lot_total(): void
    {
        [$item, $locationA] = $this->makeMultiLotItem();
        $user = $item->household->members()->firstOrFail()->user;

        $this->expectException(ValidationException::class);

        app(UpdateInventoryItem::class)->execute($item, InventoryItemData::fromArray([
            'name' => 'Cables',
            'quantity' => 4,
            'location_id' => $locationA,
        ]), $user);
    }
}
