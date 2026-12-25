<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\AdjustInventoryStock;
use App\Actions\Inventory\DeleteRestockRule;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\AdjustInventoryStockData;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Events\Inventory\InventoryLowStockDetected;
use App\Models\InventoryItemUnit;
use App\Models\InventoryRestockRule;
use App\Models\ListItem;
use App\Models\ShoppingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryStockAndRestockActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_adjust_stock_delta_and_set_reconcile_lots_and_units(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $item = $this->makeItem($household, $user, ['quantity' => 5, 'location_id' => $room->id]);
        InventoryItemUnit::factory()->forItem($item)->create(['location_id' => $room->id]);

        $result = app(AdjustInventoryStock::class)->execute(
            $item,
            AdjustInventoryStockData::fromArray(['mode' => 'delta', 'quantity' => -2, 'reason' => 'Rotura', 'notes' => 'Se rompió uno']),
            $user,
        );

        $this->assertSame(6.0, $result->previousTotal);
        $this->assertSame(4.0, $result->newTotal);
        $this->assertSame(3.0, $result->item->quantity);
        $this->assertSame(3.0, $item->lots()->where('location_id', $room->id)->firstOrFail()->quantity);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.stock_adjusted', 'subject_id' => $item->id]);

        $setResult = app(AdjustInventoryStock::class)->execute(
            $result->item,
            AdjustInventoryStockData::fromArray(['mode' => 'set', 'quantity' => 8]),
            $user,
        );
        $this->assertSame(8.0, $setResult->newTotal);
        $this->assertSame(7.0, $setResult->item->quantity);
        $this->assertSame(7.0, $item->lots()->where('location_id', $room->id)->firstOrFail()->quantity);

        try {
            app(AdjustInventoryStock::class)->execute(
                $setResult->item,
                AdjustInventoryStockData::fromArray(['mode' => 'set', 'quantity' => 0.5]),
                $user,
            );
            $this->fail('Stock below individualized units should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $unlocated = $this->makeItem($household, $user, ['name' => 'Suelto', 'quantity' => 2]);
        $unlocatedResult = app(AdjustInventoryStock::class)->execute(
            $unlocated,
            AdjustInventoryStockData::fromArray(['mode' => 'delta', 'quantity' => 1]),
            $user,
        );
        $this->assertSame(3.0, $unlocatedResult->item->quantity);
        $this->assertSame(0, $unlocatedResult->item->lots()->count());
    }

    public function test_update_restock_rule_validates_household_list_and_can_be_deleted(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['quantity' => 2]);
        $list = ShoppingList::factory()->create(['household_id' => $household->id, 'created_by' => $user->id]);
        $personal = ShoppingList::factory()->create(['household_id' => null, 'created_by' => $user->id]);
        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();
        $foreignList = ShoppingList::factory()->create(['household_id' => $otherHousehold->id, 'created_by' => $otherUser->id]);

        foreach ([$personal, $foreignList] as $badList) {
            try {
                app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
                    'min_quantity' => 2,
                    'default_shopping_list_id' => $badList->id,
                ]), $user);
                $this->fail('Non-household list should fail.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('default_shopping_list_id', $exception->errors());
            }
        }

        $rule = app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 6,
            'warning_threshold' => 4,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        $this->assertSame(2.0, $rule->min_quantity);
        $this->assertSame($list->id, $rule->default_shopping_list_id);

        app(DeleteRestockRule::class)->execute($item, $user);
        $this->assertSame(0, InventoryRestockRule::query()->where('inventory_item_id', $item->id)->count());
    }

    public function test_manual_stock_adjust_adds_pending_shopping_item_dedupes_and_dispatches_event(): void
    {
        Event::fake([InventoryLowStockDetected::class]);
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Despensa');
        $list = ShoppingList::factory()->create(['household_id' => $household->id, 'created_by' => $user->id, 'name' => 'Compra semanal']);
        $item = $this->makeItem($household, $user, ['name' => 'Papel higiénico', 'quantity' => 5, 'unit' => 'pack', 'location_id' => $room->id]);
        app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 10,
            'warning_threshold' => 3,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        $result = app(AdjustInventoryStock::class)->execute(
            $item,
            AdjustInventoryStockData::fromArray(['mode' => 'delta', 'quantity' => -3]),
            $user,
        );

        $this->assertTrue($result->lowStock);
        $this->assertTrue($result->addedToList);
        $this->assertSame('Compra semanal', $result->listName);
        $this->assertNotNull($result->listItemId);
        Event::assertDispatched(InventoryLowStockDetected::class, fn (InventoryLowStockDetected $event): bool => $event->item->id === $item->id && $event->stock === 2.0);

        $listItem = ListItem::query()->findOrFail($result->listItemId);
        $this->assertSame($list->id, $listItem->list_id);
        $this->assertSame($item->id, $listItem->inventory_item_id);
        $this->assertSame('Papel higiénico', $listItem->custom_name);
        $this->assertSame(10.0, $listItem->quantity);
        $this->assertSame(__('inventory.units.pack'), $listItem->unit);
        $this->assertFalse($listItem->is_checked);

        $second = app(AdjustInventoryStock::class)->execute(
            $result->item,
            AdjustInventoryStockData::fromArray(['mode' => 'delta', 'quantity' => -1]),
            $user,
        );
        $this->assertTrue($second->lowStock);
        $this->assertFalse($second->addedToList);
        $this->assertSame($listItem->id, $second->listItemId);
        $this->assertSame(1, ListItem::query()->where('list_id', $list->id)->where('inventory_item_id', $item->id)->count());
    }

    public function test_alerts_disabled_skips_event_and_item_update_only_dispatches_event_without_list_add(): void
    {
        Event::fake([InventoryLowStockDetected::class]);
        [$household, $user] = $this->makeInventoryHousehold();
        $list = ShoppingList::factory()->create(['household_id' => $household->id, 'created_by' => $user->id]);
        $item = $this->makeItem($household, $user, ['name' => 'Jabón', 'quantity' => 5]);
        app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 4,
            'target_quantity' => 4,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => false,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        $disabled = app(AdjustInventoryStock::class)->execute(
            $item,
            AdjustInventoryStockData::fromArray(['mode' => 'delta', 'quantity' => -2]),
            $user,
        );
        $this->assertTrue($disabled->lowStock);
        Event::assertNotDispatched(InventoryLowStockDetected::class);
        $this->assertTrue($disabled->addedToList);
        $this->assertSame(1, ListItem::query()->where('inventory_item_id', $item->id)->count());

        $item2 = $this->makeItem($household, $user, ['name' => 'Detergente', 'quantity' => 2]);
        app(UpdateRestockRule::class)->execute($item2, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 5,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        app(UpdateInventoryItem::class)->execute($item2, InventoryItemData::fromArray([
            'name' => 'Detergente',
            'quantity' => 1,
            'unit' => 'unit',
        ]), $user);

        Event::assertDispatched(InventoryLowStockDetected::class, fn (InventoryLowStockDetected $event): bool => $event->item->id === $item2->id);
        $this->assertSame(0, ListItem::query()->where('inventory_item_id', $item2->id)->count());
    }
}
