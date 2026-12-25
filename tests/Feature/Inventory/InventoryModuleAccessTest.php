<?php

namespace Tests\Feature\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Enums\HouseholdModule;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InventoryModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_module_enum_and_config_are_wired(): void
    {
        $this->assertSame('inventory', HouseholdModule::Inventory->value);
        $this->assertSame('Inventory', HouseholdModule::Inventory->label());
        $this->assertSame('Boxes', HouseholdModule::Inventory->icon());

        $config = config('household_modules.modules.inventory');
        $this->assertIsArray($config);
        $this->assertSame('households.modules.inventory_label', $config['label']);
        $this->assertSame('households.modules.inventory_description', $config['description']);
        $this->assertSame('Boxes', $config['icon']);
        $this->assertArrayHasKey('shopping_lists', $config['dependencies']);
        $this->assertArrayHasKey('economy', $config['dependencies']);
        $this->assertSame('info', $config['dependencies']['shopping_lists']['severity']);
        $this->assertSame('info', $config['dependencies']['economy']['severity']);
        $this->assertNotSame('households.modules.missingShoppingListsInventory', __('households.modules.missingShoppingListsInventory'));
        $this->assertNotSame('households.modules.missingEconomyInventory', __('households.modules.missingEconomyInventory'));
        $this->assertNotSame('households.modules.inventory_label', __('households.modules.inventory_label'));
        $this->assertNotSame('households.modules.inventory_description', __('households.modules.inventory_description'));

        foreach (['manage_items', 'manage_locations', 'loans', 'stock_control', 'link_economy'] as $feature) {
            $this->assertArrayHasKey($feature, $config['features']);
        }
    }

    public function test_inventory_module_is_enabled_by_default_for_new_households(): void
    {
        $household = Household::factory()->create();

        $this->assertTrue($household->isModuleEnabled(HouseholdModule::Inventory));
    }

    public function test_access_profiles_grant_the_expected_inventory_levels(): void
    {
        $this->assertSame('write', HouseholdAccessProfile::Admin->permissions()['inventory']);
        $this->assertSame('write', HouseholdAccessProfile::Member->permissions()['inventory']);
        $this->assertSame('read', HouseholdAccessProfile::Buyer->permissions()['inventory']);
        $this->assertSame('read', HouseholdAccessProfile::Reader->permissions()['inventory']);
    }

    public function test_inventory_routes_follow_inventory_read_and_write_access(): void
    {
        Route::middleware(['web', 'permission:households.inventory.index'])
            ->get('/households/{household}/__inventory_probe', static fn (): string => 'ok')
            ->name('households.inventory.index');

        Route::middleware(['web', 'permission:households.inventory.items.store'])
            ->post('/households/{household}/__inventory_probe_items', static fn (): string => 'ok')
            ->name('households.inventory.items.store');

        [$household, $owner] = $this->householdWithAdmin();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);
        $buyer = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Buyer,
        ]);
        $writer = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Member,
        ]);

        $this->actingAs($owner->user)->get("/households/{$household->id}/__inventory_probe")->assertOk();
        $this->actingAs($owner->user)->post("/households/{$household->id}/__inventory_probe_items")->assertOk();

        $this->actingAs($reader->user)->get("/households/{$household->id}/__inventory_probe")->assertOk();
        $this->actingAs($reader->user)->post("/households/{$household->id}/__inventory_probe_items")->assertForbidden();

        $this->actingAs($buyer->user)->get("/households/{$household->id}/__inventory_probe")->assertOk();
        $this->actingAs($buyer->user)->post("/households/{$household->id}/__inventory_probe_items")->assertForbidden();

        $this->actingAs($writer->user)->get("/households/{$household->id}/__inventory_probe")->assertOk();
        $this->actingAs($writer->user)->post("/households/{$household->id}/__inventory_probe_items")->assertOk();
    }

    public function test_disabled_inventory_module_or_revoked_permission_blocks_routes(): void
    {
        Route::middleware(['web', 'permission:households.inventory.index'])
            ->get('/households/{household}/__inventory_probe_disabled', static fn (): string => 'ok')
            ->name('households.inventory.index');

        [$household, $owner] = $this->householdWithAdmin();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);

        $this->actingAs($reader->user)->get("/households/{$household->id}/__inventory_probe_disabled")->assertOk();

        $household->modules()->where('module', 'inventory')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($reader->user_id);

        $this->actingAs($reader->user)->get("/households/{$household->id}/__inventory_probe_disabled")->assertForbidden();
    }

    public function test_capabilities_expose_inventory_entry(): void
    {
        [$household, $owner] = $this->householdWithAdmin();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);

        $this->assertSame(
            ['read' => true, 'write' => false],
            app(HouseholdAccess::class)->capabilities($reader->user, $household)['inventory'],
        );
        $this->assertSame(
            ['read' => true, 'write' => true],
            app(HouseholdAccess::class)->capabilities($owner->user, $household)['inventory'],
        );
    }

    /** @return array{0: Household, 1: HouseholdMember} */
    private function householdWithAdmin(): array
    {
        $owner = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        $admin = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => 'admin',
            'access_profile' => HouseholdAccessProfile::Admin,
        ]);

        return [$household, $admin];
    }
}
