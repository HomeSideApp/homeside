<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\ArchiveInventoryItem;
use App\Actions\Inventory\CreateInventoryItem;
use App\Actions\Inventory\IndividualizeInventoryUnits;
use App\Actions\Inventory\MoveInventoryItem;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Data\Inventory\IndividualizeInventoryUnitsData;
use App\Data\Inventory\InventoryArchiveData;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\MoveInventoryItemData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\Inventory\InventoryArchiveReason;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Enums\Inventory\InventoryOwnerType;
use App\Models\HouseholdMember;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLoan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryItemActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_create_item_generates_code_initial_lot_and_full_fields(): void
    {
        [$household, $user, $member, $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Garaje');
        $category = $this->makeCategory($household);

        $item = app(CreateInventoryItem::class)->execute($household, InventoryItemData::fromArray([
            'category_id' => $category->id,
            'name' => 'Taladro percutor',
            'description' => '18V',
            'quantity' => 3,
            'unit' => 'unit',
            'condition' => 'good',
            'owner_type' => 'member',
            'owner_member_id' => $member->id,
            'tags' => ['tools', 'garage'],
            'manufacturer' => 'Bosch',
            'model' => 'GSB',
            'specs' => [['label' => 'Voltage', 'value' => '18V']],
            'purchase_price_minor' => 12000,
            'currency' => 'EUR',
            'acquisition_method' => 'purchase',
            'condition_at_acquisition' => 'new',
            'location_id' => $room->id,
            'notes' => 'Buen estado',
        ]), $user);

        $this->assertSame('HS-INV-0001', $item->code);
        $this->assertSame(3.0, $item->quantity);
        $this->assertSame($member->id, $item->owner_member_id);
        $this->assertSame(InventoryOwnerType::Member, $item->owner_type);
        $this->assertSame(['tools', 'garage'], $item->tags);
        $this->assertSame([['label' => 'Voltage', 'value' => '18V']], $item->specs);
        $this->assertSame(3.0, $item->lots->firstWhere('location_id', $room->id)->quantity);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.created', 'subject_id' => $item->id]);

        $zero = $this->makeItem($household, $user, ['name' => 'Consumible', 'quantity' => 0, 'location_id' => $room->id]);
        $this->assertSame(0, $zero->lots()->count());
        $this->assertSame('HS-INV-0002', $zero->code);
    }

    public function test_create_item_validates_cross_household_references_and_owner(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        [$otherHousehold, $otherUser, $otherMember, $otherRoot] = $this->makeInventoryHousehold();
        $foreignCategory = $this->makeCategory($otherHousehold);

        $cases = [
            [['category_id' => $foreignCategory->id], 'category_id'],
            [['location_id' => $otherRoot->id], 'location_id'],
            [['owner_type' => 'member', 'owner_member_id' => $otherMember->id], 'owner_member_id'],
            [['owner_type' => 'member'], 'owner_member_id'],
        ];

        foreach ($cases as [$payload, $key]) {
            try {
                app(CreateInventoryItem::class)->execute(
                    $household,
                    InventoryItemData::fromArray(array_merge(['name' => 'Bad ref', 'quantity' => 1], $payload)),
                    $user,
                );
                $this->fail('Expected validation error on '.$key);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($key, $exception->errors());
            }
        }
    }

    public function test_update_item_reconciles_lots_when_quantity_and_location_change(): void
    {
        [$household, $user, $member, $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Taller');
        $room2 = $this->makeLocation($household, $user, $root, 'Trastero');
        $item = $this->makeItem($household, $user, ['quantity' => 2, 'location_id' => $room->id]);

        $updated = app(UpdateInventoryItem::class)->execute($item, InventoryItemData::fromArray([
            'name' => 'Taladro actualizado',
            'quantity' => 5,
            'unit' => 'unit',
            'condition' => 'fair',
            'owner_type' => 'member',
            'owner_member_id' => $member->id,
            'tags' => ['nuevo'],
            'specs' => [['label' => 'Peso', 'value' => '2kg']],
            'location_id' => $room->id,
        ]), $user);

        $this->assertSame(5.0, $updated->quantity);
        $this->assertSame(5.0, $updated->lots->firstWhere('location_id', $room->id)->quantity);
        $this->assertSame(InventoryItemCondition::Fair, $updated->condition);

        try {
            app(UpdateInventoryItem::class)->execute($updated, InventoryItemData::fromArray([
                'name' => 'Taladro actualizado',
                'quantity' => 1,
                'location_id' => $room->id,
            ]), $user);
            $this->fail('Quantity below located lots should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $unlocated = $this->makeItem($household, $user, ['name' => 'Cable', 'quantity' => 4]);
        $located = app(UpdateInventoryItem::class)->execute($unlocated, InventoryItemData::fromArray([
            'name' => 'Cable',
            'quantity' => 4,
            'location_id' => $room->id,
        ]), $user);
        $this->assertSame(4.0, $located->lots->firstWhere('location_id', $room->id)->quantity);

        $moved = app(UpdateInventoryItem::class)->execute($located, InventoryItemData::fromArray([
            'name' => 'Cable',
            'quantity' => 4,
            'location_id' => $room2->id,
        ]), $user);
        $this->assertSame(0, $moved->lots->where('location_id', $room->id)->count());
        $this->assertSame(4.0, $moved->lots->firstWhere('location_id', $room2->id)->quantity);
    }

    public function test_archive_item_blocks_active_loans_and_keeps_history(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $item = $this->makeItem($household, $user, ['quantity' => 2, 'location_id' => $room->id]);
        $replacement = $this->makeItem($household, $user, ['name' => 'Nuevo']);

        $loan = InventoryLoan::factory()->create([
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'returned_quantity' => 0,
            'returned_at' => null,
        ]);

        try {
            app(ArchiveInventoryItem::class)->execute($item, InventoryArchiveData::fromArray([
                'reason' => 'end_of_life',
            ]), $user);
            $this->fail('Active loan should block archive.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('item', $exception->errors());
        }

        $loan->update(['returned_quantity' => 1, 'returned_at' => now()]);

        try {
            app(ArchiveInventoryItem::class)->execute($item, InventoryArchiveData::fromArray([
                'reason' => 'substituted_by_new',
                'replaced_by_item_id' => $item->id,
            ]), $user);
            $this->fail('Self replacement should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('replaced_by_item_id', $exception->errors());
        }

        $archived = app(ArchiveInventoryItem::class)->execute($item, InventoryArchiveData::fromArray([
            'reason' => 'substituted_by_new',
            'replaced_by_item_id' => $replacement->id,
            'notes' => 'Se cambió por uno nuevo',
        ]), $user);
        $this->assertSame(InventoryItemLifecycleStatus::Archived, $archived->lifecycle_status);
        $this->assertSame(InventoryArchiveReason::SubstitutedByNew, $archived->archive_reason);
        $this->assertSame($replacement->id, $archived->replaced_by_item_id);
        $this->assertNotNull($archived->archived_at);
        $this->assertSame(1, $archived->lots()->count());
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.archived', 'subject_id' => $item->id]);

        try {
            app(ArchiveInventoryItem::class)->execute($archived, InventoryArchiveData::fromArray([]), $user);
            $this->fail('Already archived should fail.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_move_item_handles_partial_full_unlocated_and_unit_moves(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Room A');
        $room2 = $this->makeLocation($household, $user, $root, 'Room B');
        $item = $this->makeItem($household, $user, ['quantity' => 4, 'location_id' => $room->id]);

        $moved = app(MoveInventoryItem::class)->execute($item, MoveInventoryItemData::fromArray([
            'location_id' => $room2->id,
            'quantity' => 2,
            'notes' => 'Parcial',
        ]), $user);
        $this->assertSame(2.0, $moved->lots->where('location_id', $room->id)->first()->quantity);
        $this->assertSame(2.0, $moved->lots->where('location_id', $room2->id)->first()->quantity);

        $allFromRoom = app(MoveInventoryItem::class)->execute($moved, MoveInventoryItemData::fromArray([
            'location_id' => $room2->id,
            'from_location_id' => $room->id,
        ]), $user);
        $this->assertSame(0, $allFromRoom->lots->where('location_id', $room->id)->count());
        $this->assertSame(4.0, $allFromRoom->lots->where('location_id', $room2->id)->first()->quantity);

        $unlocated = $this->makeItem($household, $user, ['name' => 'Suelto', 'quantity' => 3]);
        $located = app(MoveInventoryItem::class)->execute($unlocated, MoveInventoryItemData::fromArray([
            'location_id' => $room->id,
        ]), $user);
        $this->assertSame(3.0, $located->lots->where('location_id', $room->id)->first()->quantity);

        $unit = InventoryItemUnit::factory()->forItem($located)->create(['location_id' => $room->id]);
        $unitMoved = app(MoveInventoryItem::class)->execute($located, MoveInventoryItemData::fromArray([
            'location_id' => $room2->id,
            'unit_ids' => [$unit->id],
        ]), $user);
        $this->assertSame($room2->id, $unitMoved->units->firstWhere('id', $unit->id)->location_id);
        $this->assertSame(1, $unitMoved->lots()->where('location_id', $room->id)->count());

        try {
            app(MoveInventoryItem::class)->execute($located, MoveInventoryItemData::fromArray([
                'location_id' => $room2->id,
                'quantity' => 99,
            ]), $user);
            $this->fail('Insufficient bulk should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        try {
            app(MoveInventoryItem::class)->execute($located, MoveInventoryItemData::fromArray([
                'location_id' => $room->id,
                'from_location_id' => $room->id,
            ]), $user);
            $this->fail('Same source and target should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('location_id', $exception->errors());
        }

        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.moved', 'subject_id' => $item->id]);
    }

    public function test_individualize_units_creates_codes_and_keeps_total_stock(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $room2 = $this->makeLocation($household, $user, $root, 'Cocina');
        $item = $this->makeItem($household, $user, ['quantity' => 5, 'location_id' => $room->id]);

        $units = app(IndividualizeInventoryUnits::class)->execute($item, IndividualizeInventoryUnitsData::fromArray([
            'count' => 2,
            'serial_prefix' => 'SN',
        ]), $user);

        $this->assertCount(2, $units);
        $this->assertSame('SN-01', $units[0]->serial_number);
        $this->assertSame('SN-02', $units[1]->serial_number);
        $this->assertSame('HS-INV-0001-01', $units[0]->qr_code);
        $this->assertSame('HS-INV-0001-02', $units[1]->qr_code);
        $this->assertSame($room->id, $units[0]->location_id);
        $this->assertSame(3.0, $item->fresh()->quantity);
        $this->assertSame(5.0, $item->fresh()->totalStock());
        $this->assertSame(3.0, $item->lots()->where('location_id', $room->id)->firstOrFail()->quantity);

        $extra = app(IndividualizeInventoryUnits::class)->execute($item->fresh(), IndividualizeInventoryUnitsData::fromArray([
            'count' => 1,
            'serial_prefix' => 'SN',
            'location_id' => $room2->id,
        ]), $user);
        $this->assertSame('SN-03', $extra[0]->serial_number);
        $this->assertSame($room2->id, $extra[0]->location_id);
        $this->assertSame(2.0, $item->fresh()->quantity);

        $unlocated = $this->makeItem($household, $user, ['name' => 'Sin ubicar', 'quantity' => 2]);
        try {
            app(IndividualizeInventoryUnits::class)->execute($unlocated, IndividualizeInventoryUnitsData::fromArray(['count' => 1]), $user);
            $this->fail('Unlocated bulk should not individualize.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('count', $exception->errors());
        }
    }

    public function test_reader_cannot_create_or_move_items(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['quantity' => 1, 'location_id' => $root->id]);
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);

        $this->expectException(AuthorizationException::class);
        app(MoveInventoryItem::class)->execute($item, MoveInventoryItemData::fromArray([
            'location_id' => $root->id,
        ]), $reader->user);
    }
}
