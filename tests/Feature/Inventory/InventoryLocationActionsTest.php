<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\AssignItemsToLocation;
use App\Actions\Inventory\CreateInventoryLocation;
use App\Actions\Inventory\DeleteInventoryLocation;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\MoveInventoryLocation;
use App\Actions\Inventory\UpdateInventoryLocation;
use App\Data\Inventory\AssignItemsToLocationData;
use App\Data\Inventory\InventoryLocationData;
use App\Data\Inventory\MoveInventoryLocationData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\HouseholdMember;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryLocationActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_create_location_generates_path_depth_and_qr_code(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();

        $room = $this->makeLocation($household, $user, $root, 'Salón');

        $this->assertSame($root->id, $room->parent_id);
        $this->assertSame(1, $room->depth);
        $this->assertSame($root->path.$room->id.'/', $room->path);
        $this->assertMatchesRegularExpression('/^LOC-ROO-\d{2,}$/', $room->qr_code);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'location.created', 'subject_id' => $room->id]);
    }

    public function test_create_location_validates_home_custom_type_and_sibling_name(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $this->makeLocation($household, $user, $root, 'Cocina');

        $cases = [
            [['name' => 'Garaje', 'type' => 'home'], 'type'],
            [['name' => 'Cajón raro', 'type' => 'custom'], 'custom_type'],
            [['name' => 'cocina', 'type' => 'room'], 'name'],
        ];

        foreach ($cases as [$payload, $errorKey]) {
            try {
                app(CreateInventoryLocation::class)->execute(
                    $household,
                    InventoryLocationData::fromArray(array_merge(['parent_id' => $root->id], $payload)),
                    $user,
                );
                $this->fail('Expected validation failure for '.$errorKey);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($errorKey, $exception->errors());
            }
        }
    }

    public function test_list_locations_builds_tree_with_occupancy_breadcrumb_and_children_counts(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $shelf = $this->makeLocation($household, $user, $room, 'Estantería', InventoryLocationType::Shelf, ['capacity_slots' => 4]);
        $this->makeItem($household, $user, ['name' => 'Libro', 'quantity' => 3, 'location_id' => $shelf->id]);
        $this->makeItem($household, $user, ['name' => 'Mando', 'quantity' => 1, 'location_id' => $room->id]);

        $tree = app(ListInventoryLocations::class)->execute($household);
        $this->assertCount(1, $tree);
        $rootNode = $tree->first();
        $this->assertSame('1', (string) $rootNode->getAttribute('children_count'));
        $roomNode = $rootNode->children->first();
        $this->assertSame($room->id, $roomNode->id);
        $this->assertSame(1, $roomNode->getAttribute('items_count'));
        $this->assertSame(1, $roomNode->getAttribute('lots_count'));
        $this->assertSame(1, $roomNode->getAttribute('occupancy'));
        $this->assertSame([$household->name, 'Sala'], $roomNode->getAttribute('breadcrumb_names'));

        $shelfNode = $roomNode->children->first();
        $this->assertSame($shelf->id, $shelfNode->id);
        $this->assertSame(1, $shelfNode->getAttribute('items_count'));
        $this->assertSame(1, $shelfNode->getAttribute('lots_count'));
        $this->assertSame(1, $shelfNode->getAttribute('occupancy'));
        $this->assertSame(25.0, $shelfNode->getAttribute('occupancy_percentage'));
        $this->assertSame([$household->name, 'Sala', 'Estantería'], $shelfNode->getAttribute('breadcrumb_names'));
    }

    public function test_update_location_guards_and_root_rename(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Cocina');
        $this->makeLocation($household, $user, $root, 'Baño');

        $renamedRoot = app(UpdateInventoryLocation::class)->execute($root, InventoryLocationData::fromArray([
            'name' => 'Casa',
            'type' => 'home',
        ]), $user);
        $this->assertSame('Casa', $renamedRoot->name);

        try {
            app(UpdateInventoryLocation::class)->execute($room, InventoryLocationData::fromArray([
                'name' => 'Cocina',
                'type' => 'home',
            ]), $user);
            $this->fail('Non-root home type should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('type', $exception->errors());
        }

        $updated = app(UpdateInventoryLocation::class)->execute($room, InventoryLocationData::fromArray([
            'name' => 'Cocina nueva',
            'type' => 'custom',
            'custom_type' => 'Office',
            'capacity_slots' => 10,
        ]), $user);
        $this->assertSame('Office', $updated->custom_type);

        try {
            app(UpdateInventoryLocation::class)->execute($room, InventoryLocationData::fromArray([
                'name' => 'baño',
                'type' => 'room',
            ]), $user);
            $this->fail('Duplicate sibling update should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }

    public function test_delete_location_guards_root_children_lots_and_units(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $shelf = $this->makeLocation($household, $user, $room, 'Estante');

        foreach ([$root, $room] as $blocked) {
            try {
                app(DeleteInventoryLocation::class)->execute($blocked, $user);
                $this->fail('Deletion should be blocked.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $empty = $this->makeLocation($household, $user, $root, 'Vacía');
        app(DeleteInventoryLocation::class)->execute($empty, $user);
        $this->assertDatabaseMissing('inventory_locations', ['id' => $empty->id]);

        $item = $this->makeItem($household, $user, ['location_id' => $shelf->id]);
        try {
            app(DeleteInventoryLocation::class)->execute($shelf, $user);
            $this->fail('Location with lot should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('location', $exception->errors());
        }

        $shelf->lots()->delete();
        InventoryItemUnit::factory()->forItem($item)->create(['location_id' => $shelf->id]);
        try {
            app(DeleteInventoryLocation::class)->execute($shelf, $user);
            $this->fail('Location with unit should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('location', $exception->errors());
        }
    }

    public function test_move_location_updates_subtree_and_rejects_invalid_targets(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $roomA = $this->makeLocation($household, $user, $root, 'Room A');
        $shelf = $this->makeLocation($household, $user, $roomA, 'Shelf');
        $roomB = $this->makeLocation($household, $user, $root, 'Room B');
        [$otherHousehold, , , $otherRoot] = $this->makeInventoryHousehold();

        try {
            app(MoveInventoryLocation::class)->execute($root, MoveInventoryLocationData::fromArray(['parent_id' => $roomB->id]), $user);
            $this->fail('Root cannot move.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
        try {
            app(MoveInventoryLocation::class)->execute($roomA, MoveInventoryLocationData::fromArray(['parent_id' => $shelf->id]), $user);
            $this->fail('Cannot move into descendant.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
        try {
            app(MoveInventoryLocation::class)->execute($roomA, MoveInventoryLocationData::fromArray(['parent_id' => $otherRoot->id]), $user);
            $this->fail('Cannot move to other household.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $moved = app(MoveInventoryLocation::class)->execute($roomA, MoveInventoryLocationData::fromArray(['parent_id' => $roomB->id]), $user);
        $this->assertSame($roomB->id, $moved->parent_id);
        $this->assertSame(2, $moved->depth);
        $this->assertSame($roomB->path.$roomA->id.'/', $moved->path);

        $updatedShelf = InventoryLocation::query()->findOrFail($shelf->id);
        $this->assertSame(3, $updatedShelf->depth);
        $this->assertSame($moved->path.$shelf->id.'/', $updatedShelf->path);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'location.moved', 'subject_id' => $roomA->id]);
    }

    public function test_assign_items_moves_bulk_quantities_and_rejects_invalid_items(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Storage');
        $item = $this->makeItem($household, $user, ['name' => 'Tornillos', 'quantity' => 4]);

        $result = app(AssignItemsToLocation::class)->execute($room, AssignItemsToLocationData::fromArray([
            'items' => [['item_id' => $item->id, 'quantity' => 2]],
            'notes' => 'Parcial',
        ]), $user);

        $this->assertSame(2.0, $result->first()->lots->firstWhere('location_id', $room->id)->quantity);
        $this->assertSame(4.0, (float) $item->fresh()->quantity);

        app(AssignItemsToLocation::class)->execute($room, AssignItemsToLocationData::fromArray([
            'items' => [['item_id' => $item->id]],
        ]), $user);
        $this->assertSame(4.0, $item->fresh()->lots()->where('location_id', $room->id)->firstOrFail()->quantity);

        try {
            app(AssignItemsToLocation::class)->execute($room, AssignItemsToLocationData::fromArray([
                'items' => [['item_id' => $item->id, 'quantity' => 5]],
            ]), $user);
            $this->fail('Insufficient bulk should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.quantity', $exception->errors());
        }

        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser);
        try {
            app(AssignItemsToLocation::class)->execute($room, AssignItemsToLocationData::fromArray([
                'items' => [['item_id' => $foreignItem->id]],
            ]), $user);
            $this->fail('Foreign item should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.item_id', $exception->errors());
        }

        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.assigned_to_location', 'subject_id' => $item->id]);
    }

    public function test_reader_cannot_manage_locations(): void
    {
        [$household] = $this->makeInventoryHousehold();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);
        $location = InventoryLocation::query()->where('household_id', $household->id)->whereNull('parent_id')->firstOrFail();

        $this->expectException(AuthorizationException::class);
        app(UpdateInventoryLocation::class)->execute($location, InventoryLocationData::fromArray([
            'name' => 'Nope',
            'type' => 'home',
        ]), $reader->user);
    }
}
