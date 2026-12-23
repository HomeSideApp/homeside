<?php

namespace Tests\Feature\Lists;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListItemSearchInListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $listsGroup = PermissionGroup::create(['key' => 'lists']);
        Permission::create(['route_name' => 'households.lists.index', 'permission_group_id' => $listsGroup->id]);
        Permission::create(['route_name' => 'households.lists.show', 'permission_group_id' => $listsGroup->id]);
        Permission::create(['route_name' => 'households.lists.search-products', 'permission_group_id' => $listsGroup->id]);
    }

    private function userWithPermissions(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'user', 'slug' => Str::slug('user')]);
        $role->syncPermissions(['households.lists.index', 'households.lists.show', 'households.lists.search-products']);
        $user->assignRole($role);

        return $user;
    }

    private function inertiaHeaders(): array
    {
        return [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'lists/Show',
            'X-Inertia-Partial-Data' => 'searchResults',
        ];
    }

    public function test_search_marks_products_pending_on_a_household_list(): void
    {
        $user = $this->userWithPermissions();
        $household = Household::factory()->create(['created_by' => $user->id]);
        HouseholdMember::create([
            'user_id' => $user->id,
            'household_id' => $household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $user->update(['active_household_id' => $household->id]);

        $list = ShoppingList::factory()->create(['created_by' => $user->id, 'household_id' => $household->id]);
        $pending = Product::factory()->create(['name' => 'Pollo']);
        $free = Product::factory()->create(['name' => 'Pollo al horno']);
        $checked = Product::factory()->create(['name' => 'Pollo comprado']);

        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $pending->id,
            'quantity' => 23,
            'unit' => 'unidades',
            'is_checked' => false,
        ]);
        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $checked->id,
            'quantity' => 2,
            'is_checked' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('households.lists.search-products', [$household, $list]).'?q=Pollo', $this->inertiaHeaders())
            ->assertOk();

        $results = collect($response->json('props.searchResults'))->keyBy('name');

        $this->assertTrue($results['Pollo']['in_list']);
        $this->assertEquals(23, $results['Pollo']['existing_quantity']);
        $this->assertSame('unidades', $results['Pollo']['existing_unit']);

        $this->assertFalse($results['Pollo al horno']['in_list']);
        $this->assertNull($results['Pollo al horno']['existing_quantity']);
        $this->assertNull($results['Pollo al horno']['existing_unit']);

        $this->assertFalse($results['Pollo comprado']['in_list']);
    }

    public function test_search_marks_products_pending_on_a_personal_list(): void
    {
        $user = $this->userWithPermissions();
        $list = ShoppingList::factory()->create(['created_by' => $user->id, 'household_id' => null]);
        $product = Product::factory()->create(['name' => 'Yerba']);

        ListItem::factory()->create([
            'list_id' => $list->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit' => 'paquetes',
            'is_checked' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('lists.search-products', [$list]).'?q=Yerba', $this->inertiaHeaders())
            ->assertOk();

        $response->assertJsonPath('props.searchResults.0.in_list', true)
            ->assertJsonPath('props.searchResults.0.existing_quantity', 3)
            ->assertJsonPath('props.searchResults.0.existing_unit', 'paquetes');
    }
}
