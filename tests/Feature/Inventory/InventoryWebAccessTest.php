<?php

namespace Tests\Feature\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Support\HouseholdAccess;

class InventoryWebAccessTest extends InventoryWebTestCase
{
    public function test_reader_can_read_inventory_pages_but_writes_are_forbidden(): void
    {
        [$household, $admin, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $admin, $root, 'Sala');
        $item = $this->makeItem($household, $admin, ['name' => 'Taladro', 'quantity' => 2]);
        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);

        $this->actingAs($reader)->get(route('households.inventory.index', $household))->assertOk();
        $this->actingAs($reader)->get(route('households.inventory.storage.index', $household))
            ->assertRedirect(route('households.inventory.index', $household));
        $this->actingAs($reader)->get(route('households.inventory.locations.show', [$household, $room]))->assertOk();
        $this->actingAs($reader)->get(route('households.inventory.items.show', [$household, $item]))->assertOk();
        $this->actingAs($reader)->get(route('households.inventory.loans.index', $household))->assertOk();

        $this->actingAs($reader)->post(route('households.inventory.items.store', $household), ['name' => 'No permitido'])->assertForbidden();
        $this->actingAs($reader)->put(route('households.inventory.items.update', [$household, $item]), ['name' => 'No permitido'])->assertForbidden();
        $this->actingAs($reader)->post(route('households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'No permitido',
            'type' => 'room',
        ])->assertForbidden();
        $this->actingAs($reader)->post(route('households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => 1,
        ])->assertForbidden();
        $this->actingAs($reader)->post(route('households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'borrower_name' => 'Luis',
        ])->assertForbidden();
        $this->assertSame(1, InventoryItem::query()->where('household_id', $household->id)->count());
    }

    public function test_member_can_write_items_using_global_categories(): void
    {
        [$household, $admin] = $this->makeAdminHousehold();
        $category = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();
        $member = $this->addMember($household, HouseholdAccessProfile::Member);

        $this->actingAs($member)->post(route('households.inventory.items.store', $household), [
            'name' => 'Martillo',
            'category_id' => $category->id,
            'quantity' => 1,
            'unit' => 'unit',
        ])->assertRedirect();
        $this->assertDatabaseHas('inventory_items', ['household_id' => $household->id, 'name' => 'Martillo']);

        $this->actingAs($member)->post(route('admin.inventory-categories.store'), [
            'name' => 'Solo admin',
        ])->assertForbidden();
        $this->assertDatabaseMissing('inventory_categories', ['name' => 'Solo admin']);
    }

    public function test_disabled_module_blocks_every_inventory_route(): void
    {
        [$household, $user] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Taladro', 'quantity' => 1]);

        $household->modules()->where('module', 'inventory')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($user->id);

        $this->actingAs($user)->get(route('households.inventory.index', $household))->assertNotFound();
        $this->actingAs($user)->get(route('households.inventory.storage.index', $household))->assertNotFound();
        $this->actingAs($user)->post(route('households.inventory.items.store', $household), [
            'name' => 'Bloqueado',
            'quantity' => 1,
        ])->assertNotFound();
        $this->actingAs($user)->post(route('households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => 1,
        ])->assertNotFound();
        $this->assertSame(1, InventoryItem::query()->where('household_id', $household->id)->count());
    }

    public function test_cross_household_reads_are_not_found_and_writes_are_forbidden(): void
    {
        [$household, $user] = $this->makeAdminHousehold();
        [$otherHousehold, $otherUser, , $otherRoot] = $this->makeAdminHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser, ['name' => 'Ajena', 'quantity' => 2]);
        $foreignLocation = $this->makeLocation($otherHousehold, $otherUser, $otherRoot, 'Sala ajena');
        $foreignLoan = InventoryLoan::factory()->create([
            'inventory_item_id' => $foreignItem->id,
            'quantity' => 1,
            'returned_quantity' => 0,
            'returned_at' => null,
        ]);

        $this->actingAs($user)->get(route('households.inventory.items.show', [$household, $foreignItem]))->assertNotFound();
        $this->actingAs($user)->get(route('households.inventory.locations.show', [$household, $foreignLocation]))->assertNotFound();
        $this->actingAs($user)->put(route('households.inventory.items.update', [$household, $foreignItem]), [
            'name' => 'Hackeado',
            'quantity' => 1,
        ])->assertForbidden();
        $this->actingAs($user)->post(route('households.inventory.items.archive', [$household, $foreignItem]), [])->assertForbidden();
        $this->actingAs($user)->delete(route('households.inventory.locations.destroy', [$household, $foreignLocation]))->assertForbidden();
        $this->actingAs($user)->post(route('households.inventory.loans.return', [$household, $foreignLoan]), [])->assertForbidden();

        $this->assertSame('Ajena', $foreignItem->refresh()->name);
        $this->assertSame('Sala ajena', InventoryLocation::query()->findOrFail($foreignLocation->id)->name);
        $this->assertNull($foreignLoan->refresh()->returned_at);
    }

    public function test_precognitive_validation_on_key_web_forms_has_no_side_effects(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Taladro', 'quantity' => 2]);
        $handled = ['Accept' => 'application/json'];

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.items.store', $household), [
                'name' => 'Taladro nuevo',
                'quantity' => 1,
                'unit' => 'unit',
            ])->assertSuccessfulPrecognition();
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Taladro nuevo']);

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.items.store', $household), ['name' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.locations.store', $household), [
                'parent_id' => $root->id,
                'name' => 'Altillo',
                'type' => 'storage',
            ])->assertSuccessfulPrecognition();
        $this->assertDatabaseMissing('inventory_locations', ['name' => 'Altillo']);

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.locations.store', $household), [
                'parent_id' => $root->id,
                'name' => 'Altillo',
                'type' => 'home',
            ])->assertStatus(422)->assertJsonValidationErrors('type');

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.loans.store', $household), [
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'borrower_name' => 'Luis',
            ])->assertSuccessfulPrecognition();
        $this->assertDatabaseCount('inventory_loans', 0);

        $this->actingAs($user)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.loans.store', $household), [
                'inventory_item_id' => $item->id,
                'quantity' => 0,
                'borrower_name' => 'Luis',
            ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        $this->actingAs($reader)->withPrecognition()->withHeaders($handled)
            ->postJson(route('households.inventory.items.store', $household), ['name' => 'Sin permisos', 'quantity' => 1])
            ->assertForbidden();
    }
}
