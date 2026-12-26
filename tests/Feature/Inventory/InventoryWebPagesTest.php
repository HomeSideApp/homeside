<?php

namespace Tests\Feature\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\Contact;
use App\Models\EconomicTransaction;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryLoan;
use App\Models\ShoppingList;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryWebPagesTest extends InventoryWebTestCase
{
    public function test_index_page_renders_contract_props_and_filters(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $household->inventoryCategories()->delete();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $box = $this->makeLocation($household, $user, $room, 'Caja azul', InventoryLocationType::Box);
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        $item = $this->makeItem($household, $user, [
            'name' => 'Taladro',
            'category_id' => $category->id,
            'quantity' => 2,
            'location_id' => $box->id,
        ]);
        InventoryItemPhoto::factory()->create(['inventory_item_id' => $item->id, 'is_primary' => true]);
        $this->makeItem($household, $user, ['name' => 'Archivado', 'quantity' => 1]);
        InventoryLoan::factory()->create(['inventory_item_id' => $item->id, 'quantity' => 1, 'returned_quantity' => 0, 'returned_at' => null]);

        $response = $this->actingAs($user)->get(route('households.inventory.index', $household));

        $response->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('inventory/Index')
            ->where('household.id', $household->id)
            ->where('household.name', $household->name)
            ->has('tree', 1)
            ->where('tree.0.id', $root->id)
            ->where('tree.0.children.0.id', $room->id)
            ->where('tree.0.children.0.children.0.id', $box->id)
            ->has('selected_location')
            ->where('selected_location.id', $root->id)
            ->has('locations', 3)
            ->where('locations.0.id', $root->id)
            ->where('locations.2.id', $box->id)
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
            ->where('categories.0.items_count', 1)
            ->has('items.data', 2)
            ->where('items.meta.total', 2)
            ->where('filters.search', '')
            ->where('filters.state', 'active')
            ->where('filters.per_page', 15)
            ->where('stats.items_count', 2)
            ->where('stats.archived_items_count', 0)
            ->where('stats.locations_count', 3)
            ->where('stats.boxes_count', 1)
            ->where('stats.active_loans_count', 1)
            ->where('can.manage_items', true)
            ->where('can.manage_locations', true)
            ->where('can.manage_categories', true)
            ->where('can.admin', true)
        );

        $filtered = $this->actingAs($user)->get(route('households.inventory.index', [
            'household' => $household,
            'search' => 'Taladro',
            'category_id' => $category->id,
            'location_id' => $box->id,
            'state' => 'active',
            'per_page' => 1,
        ]));

        $filtered->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('inventory/Index')
            ->where('selected_location.id', $box->id)
            ->where('items.data.0.id', $item->id)
            ->where('items.meta.per_page', 1)
            ->where('filters.search', 'Taladro')
            ->where('filters.category_id', $category->id)
            ->where('filters.location_id', $box->id)
            ->where('filters.state', 'active')
        );
    }

    public function test_storage_and_location_show_pages_expose_expected_props(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Trastero');
        $shelf = $this->makeLocation($household, $user, $room, 'Estantería');
        $box = $this->makeLocation($household, $user, $room, 'Caja', InventoryLocationType::Box);
        $item = $this->makeItem($household, $user, ['name' => 'Cables', 'quantity' => 3, 'location_id' => $shelf->id]);

        $this->actingAs($user)->get(route('households.inventory.storage.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Storage')
                ->where('household.id', $household->id)
                ->has('tree', 1)
                ->has('selected_location')
                ->has('locations', 4)
                ->where('stats.locations_count', 4)
                ->where('stats.boxes_count', 1)
                ->where('can.manage_locations', true)
            );

        $this->actingAs($user)->get(route('households.inventory.storage.index', [
            'household' => $household,
            'location_id' => $room->id,
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('selected_location.id', $room->id)
            ->where('selected_location.children.0.id', $box->id)
        );

        $this->actingAs($user)->get(route('households.inventory.locations.show', [$household, $shelf]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Locations/Show')
                ->where('location.id', $shelf->id)
                ->where('location.items.0.id', $item->id)
                ->where('location.contents.0.item_id', $item->id)
                ->where('location.qr_code', $shelf->qr_code)
                ->where('location.qr_payload', 'homeside://loc/'.$shelf->qr_code)
                ->has('location.activity')
                ->has('locations', 4)
                ->has('categories')
                ->has('items_for_assign', 1)
                ->where('items_for_assign.0.id', $item->id)
                ->where('qr.code', $shelf->qr_code)
                ->where('qr.payload', 'homeside://loc/'.$shelf->qr_code)
                ->where('can.manage_locations', true)
            );

        $this->actingAs($user)->get(route('households.inventory.locations.show', [$household, $box]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('location.id', $box->id)
                ->has('items_for_assign', 1)
            );
    }

    public function test_item_create_edit_and_show_pages_expose_form_props(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $household->inventoryCategories()->delete();
        $room = $this->makeLocation($household, $user, $root, 'Taller');
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        $this->addMember($household, HouseholdAccessProfile::Member);
        $transaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'title' => 'Compra herramientas',
            'amount_minor' => 4500,
            'currency' => 'EUR',
            'occurred_at' => now(),
        ]);
        $list = ShoppingList::factory()->create(['household_id' => $household->id, 'created_by' => $user->id, 'name' => 'Compra semanal']);
        $item = $this->makeItem($household, $user, ['name' => 'Taladro', 'category_id' => $category->id, 'quantity' => 2, 'location_id' => $room->id]);
        $other = $this->makeItem($household, $user, ['name' => 'Broca', 'quantity' => 1]);

        $this->actingAs($user)->get(route('households.inventory.items.create', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Items/Create')
                ->where('household.id', $household->id)
                ->where('item', null)
                ->has('categories', 1)
                ->has('locations', 2)
                ->where('locations.1.id', $room->id)
                ->where('locations.1.breadcrumb_names.1', 'Taller')
                ->has('members', 2)
                ->has('items', 2)
                ->has('economic_transactions', 1)
                ->where('economic_transactions.0.id', $transaction->id)
                ->where('economic_transactions.0.title', 'Compra herramientas')
                ->where('economic_transactions.0.amount_minor', 4500)
                ->where('economic_transactions.0.amount', '45.00')
                ->where('shopping_lists.0.id', $list->id)
                ->where('shopping_lists.0.name', 'Compra semanal')
                ->where('can.manage_items', true)
            );

        $this->actingAs($user)->get(route('households.inventory.items.edit', [$household, $item]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Items/Edit')
                ->where('item.id', $item->id)
                ->where('item.name', 'Taladro')
                ->has('items', 1)
                ->where('items.0.id', $other->id)
                ->where('can.manage_items', true)
            );

        $this->actingAs($user)->get(route('households.inventory.items.show', [$household, $item]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Items/Show')
                ->where('item.id', $item->id)
                ->where('item.code', $item->code)
                ->where('item.qr_payload', 'homeside://inv/'.$item->code)
                ->where('item.qr_url', route('households.inventory.items.qr', [$household, $item]))
                ->where('item.permissions.can_edit', true)
                ->where('qr_url', route('households.inventory.items.qr', [$household, $item]))
                ->where('qr.payload', 'homeside://inv/'.$item->code)
                ->has('categories')
                ->has('locations')
                ->has('members')
                ->has('items', 1)
                ->has('economic_transactions')
                ->has('shopping_lists')
                ->where('can.manage_items', true)
            );
    }

    public function test_loans_and_categories_pages_expose_expected_props(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $loanable = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 4, 'location_id' => $room->id]);
        $fullyLoaned = $this->makeItem($household, $user, ['name' => 'Escalera', 'quantity' => 1]);
        $activeLoan = InventoryLoan::factory()->create([
            'inventory_item_id' => $loanable->id,
            'quantity' => 1,
            'borrower_name' => 'Marta',
            'returned_quantity' => 0,
            'returned_at' => null,
            'loaned_at' => now(),
        ]);
        $returnedLoan = InventoryLoan::factory()->create([
            'inventory_item_id' => $loanable->id,
            'quantity' => 1,
            'borrower_name' => 'Luis',
            'returned_quantity' => 1,
            'returned_at' => now()->subDay(),
        ]);
        InventoryLoan::factory()->create([
            'inventory_item_id' => $fullyLoaned->id,
            'quantity' => 1,
            'borrower_name' => 'Ana',
            'returned_quantity' => 0,
            'returned_at' => null,
            'loaned_at' => now()->subHour(),
        ]);
        $contact = Contact::query()->create([
            'user_id' => $user->id,
            'household_id' => null,
            'type' => 'person',
            'display_name' => 'Marta',
        ]);
        $record = $contact->records()->create(['formatted_name' => 'Marta']);
        DB::table('contact_emails')->insert(['contact_record_id' => $record->id, 'value' => 'marta@example.com', 'preferred' => true]);
        DB::table('contact_phones')->insert(['contact_record_id' => $record->id, 'value' => '600111222', 'preferred' => true]);

        $this->actingAs($user)->get(route('households.inventory.loans.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Loans')
                ->where('household.id', $household->id)
                ->has('active_loans', 2)
                ->where('active_loans.0.id', $activeLoan->id)
                ->where('active_loans.0.item.total_stock', 4)
                ->where('active_loans.0.item.active_loaned_quantity', 1)
                ->has('recent_returns', 1)
                ->where('recent_returns.0.id', $returnedLoan->id)
                ->has('loanable_items', 1)
                ->where('loanable_items.0.id', $loanable->id)
                ->where('loanable_items.0.available_quantity', 3)
                ->where('loanable_items.0.primary_location.id', $room->id)
                ->has('contacts', 1)
                ->where('contacts.0.id', $contact->id)
                ->where('contacts.0.name', 'Marta')
                ->where('contacts.0.email', 'marta@example.com')
                ->where('contacts.0.phone', '600111222')
                ->where('can.manage_loans', true)
            );

        $household->inventoryCategories()->delete();
        $category = $this->makeCategory($household, ['name' => 'Electrónica']);
        $this->actingAs($user)->get(route('households.inventory.categories.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Categories/Index')
                ->where('household.id', $household->id)
                ->has('categories.data', 1)
                ->where('categories.data.0.id', $category->id)
                ->where('categories.meta.total', 1)
                ->where('categories.meta.per_page', 10)
                ->where('filters.search', '')
                ->where('filters.per_page', 10)
                ->where('can_manage', true)
                ->where('can.admin', true)
            );

        $this->actingAs($user)->get(route('households.inventory.categories.index', [
            'household' => $household,
            'search' => 'Electr',
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.id', $category->id)
            ->where('filters.search', 'Electr')
        );

        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        $this->actingAs($reader)->get(route('households.inventory.categories.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('can_manage', false)
                ->where('can.manage_items', false)
                ->where('can.admin', false)
            );
    }
}
