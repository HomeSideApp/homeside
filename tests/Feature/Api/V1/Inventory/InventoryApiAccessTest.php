<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Models\InventoryLoan;
use App\Models\User;
use App\Support\HouseholdAccess;
use Laravel\Sanctum\Sanctum;

class InventoryApiAccessTest extends InventoryApiTestCase
{
    public function test_inventory_api_requires_authentication(): void
    {
        [$household] = $this->makeAdminInventoryHousehold();

        $this->getJson(route('api.v1.households.inventory.items.index', $household))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_non_member_and_disabled_module_are_blocked(): void
    {
        [$household, $admin] = $this->makeAdminInventoryHousehold();
        $outsider = User::factory()->create();
        $outsider->assignRole('user');
        Sanctum::actingAs($outsider);

        $this->getJson(route('api.v1.households.inventory.items.index', $household))
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        Sanctum::actingAs($admin);
        $household->modules()->where('module', 'inventory')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($admin->id);

        $this->getJson(route('api.v1.households.inventory.items.index', $household))
            ->assertNotFound();
    }

    public function test_reader_can_read_but_cannot_write(): void
    {
        [$household, , , $root] = $this->makeAdminInventoryHousehold();
        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        Sanctum::actingAs($reader);

        $this->getJson(route('api.v1.households.inventory.locations.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.inventory.items.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.inventory.categories.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.inventory.loans.index', $household))->assertOk();
        $this->getJson(route('api.v1.households.inventory.scan', ['household' => $household, 'code' => $root->qr_code]))->assertOk();

        $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Garaje',
            'type' => 'garage',
        ])->assertForbidden()->assertJsonPath('code', 'forbidden');

        $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => 'Taladro',
        ])->assertForbidden();

        $this->postJson(route('api.v1.households.inventory.categories.store', $household), [
            'name' => 'Camping',
        ])->assertForbidden();
    }

    public function test_member_can_write_inventory_but_not_categories(): void
    {
        [$household, $admin, , $root] = $this->makeAdminInventoryHousehold();
        $member = $this->addMember($household, HouseholdAccessProfile::Member);
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        Sanctum::actingAs($member);

        $locationResponse = $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Taller',
            'type' => 'room',
        ])->assertCreated()->assertJsonPath('data.name', 'Taller');

        $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => 'Taladro',
            'location_id' => $locationResponse->json('data.id'),
        ])->assertCreated();

        $this->postJson(route('api.v1.households.inventory.categories.store', $household), [
            'name' => 'Camping',
        ])->assertForbidden();

        $this->putJson(route('api.v1.households.inventory.categories.update', [$household, $category]), [
            'name' => 'Otra',
        ])->assertForbidden();

        $this->deleteJson(route('api.v1.households.inventory.categories.destroy', [$household, $category]))
            ->assertForbidden();

        Sanctum::actingAs($admin);
    }

    public function test_cross_household_resources_are_hidden_or_rejected(): void
    {
        [$household, $admin] = $this->makeAdminInventoryHousehold();
        [$otherHousehold, $otherAdmin] = $this->makeAdminInventoryHousehold();
        $otherItem = $this->makeItem($otherHousehold, $otherAdmin, ['name' => 'Ajeno', 'quantity' => 2]);
        $otherRoom = $this->makeLocation($otherHousehold, $otherAdmin, null, 'Ajena');
        $otherLoan = InventoryLoan::factory()->create(['inventory_item_id' => $otherItem->id, 'quantity' => 1]);
        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.households.inventory.items.show', [$household, $otherItem]))
            ->assertNotFound();
        $this->getJson(route('api.v1.households.inventory.locations.show', [$household, $otherRoom]))
            ->assertNotFound();

        $this->postJson(route('api.v1.households.inventory.items.archive', [$household, $otherItem]), [])
            ->assertForbidden();
        $this->postJson(route('api.v1.households.inventory.loans.return', [$household, $otherLoan]), [])
            ->assertForbidden();
    }
}
