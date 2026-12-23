<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\HouseholdRecipe;
use App\Models\ListItem;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Recipe;
use App\Models\Role;
use App\Models\ShoppingList;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HouseholdIconAndStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $alfa;

    private Household $beta;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['key' => 'households']);
        Permission::create(['route_name' => 'households.index', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.store', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.edit', 'permission_group_id' => $group->id]);
        Permission::create(['route_name' => 'households.settings.update', 'permission_group_id' => $group->id]);

        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        $role->syncPermissions(Permission::all());

        $this->user = User::factory()->create();
        $this->user->assignRole($role);

        $this->alfa = Household::factory()->create([
            'name' => 'Alfa',
            'created_by' => $this->user->id,
            'color' => '#5B8C5A',
            'icon' => 'sparkles',
        ]);
        $this->beta = Household::factory()->create([
            'name' => 'Beta',
            'created_by' => $this->user->id,
        ]);

        foreach ([$this->alfa, $this->beta] as $household) {
            HouseholdMember::create([
                'user_id' => $this->user->id,
                'household_id' => $household->id,
                'role' => 'admin',
                'joined_at' => now(),
            ]);
        }

        $this->user->update(['active_household_id' => $this->alfa->id]);
    }

    public function test_create_rejects_an_icon_outside_the_allowlist_without_creating_the_household(): void
    {
        $householdsBefore = Household::count();

        $response = $this->actingAs($this->user)
            ->post(route('households.store'), [
                'name' => 'Hogar con icono inválido',
                'icon' => 'rocket',
            ]);

        $response->assertSessionHasErrors('icon');
        $this->assertSame($householdsBefore, Household::count());
        $this->assertDatabaseMissing('households', ['name' => 'Hogar con icono inválido']);
    }

    public function test_create_persists_an_allowlisted_icon(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('households.store'), [
                'name' => 'Casa del árbol',
                'icon' => 'tent-tree',
            ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('households', [
            'name' => 'Casa del árbol',
            'icon' => 'tent-tree',
        ]);
    }

    public function test_settings_update_accepts_every_allowlisted_icon(): void
    {
        foreach (Household::ICON_KEYS as $icon) {
            $response = $this->actingAs($this->user)
                ->post(route('households.settings.update', $this->alfa), [
                    'name' => $this->alfa->name,
                    'icon' => $icon,
                ]);

            $response->assertSessionHasNoErrors();
            $this->assertSame($icon, $this->alfa->fresh()->icon);
        }
    }

    public function test_settings_update_rejects_an_icon_outside_the_allowlist(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('households.settings.update', $this->alfa), [
                'name' => $this->alfa->name,
                'icon' => 'rocket',
            ]);

        $response->assertSessionHasErrors('icon');
        $this->assertSame('sparkles', $this->alfa->fresh()->icon);
    }

    public function test_settings_edit_exposes_the_household_icon(): void
    {
        $this->actingAs($this->user)
            ->get(route('households.settings.edit', $this->alfa))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->where('household.icon', 'sparkles'));
    }

    public function test_index_exposes_icon_tags_and_stats_with_exact_counts(): void
    {
        $familia = Tag::create(['name' => 'Familia', 'slug' => 'familia', 'type' => 'predefined']);
        $viajes = Tag::create(['name' => 'Viajes', 'slug' => 'viajes', 'type' => 'custom']);
        $this->alfa->tags()->attach($familia->id);
        $this->beta->tags()->attach($viajes->id);

        // Alfa: two lists with 2 unchecked + 1 unchecked and one checked item.
        $firstList = ShoppingList::factory()->create([
            'household_id' => $this->alfa->id,
            'created_by' => $this->user->id,
        ]);
        $secondList = ShoppingList::factory()->create([
            'household_id' => $this->alfa->id,
            'created_by' => $this->user->id,
        ]);
        ListItem::factory()->count(2)->unchecked()->create(['list_id' => $firstList->id]);
        ListItem::factory()->checked()->create(['list_id' => $firstList->id]);
        ListItem::factory()->unchecked()->create(['list_id' => $secondList->id]);

        // Beta: one list with a single unchecked item.
        $betaList = ShoppingList::factory()->create([
            'household_id' => $this->beta->id,
            'created_by' => $this->user->id,
        ]);
        ListItem::factory()->unchecked()->create(['list_id' => $betaList->id]);

        // A private list must not count towards any household.
        $privateList = ShoppingList::factory()->create([
            'household_id' => null,
            'created_by' => $this->user->id,
        ]);
        ListItem::factory()->unchecked()->create(['list_id' => $privateList->id]);

        // Alfa: two shared recipes; Beta: one shared recipe.
        foreach ([$this->alfa, $this->alfa, $this->beta] as $household) {
            $recipe = Recipe::factory()->create([
                'created_by' => $this->user->id,
                'owner_id' => $this->user->id,
            ]);
            HouseholdRecipe::create([
                'household_id' => $household->id,
                'recipe_id' => $recipe->id,
                'shared_by' => $this->user->id,
            ]);
        }

        // Alfa expenses: 12.34 + 5.67 = 18.01 (income excluded). Beta: 10.23.
        EconomicTransaction::factory()->forHousehold($this->alfa)->create([
            'created_by' => $this->user->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 1234,
        ]);
        EconomicTransaction::factory()->forHousehold($this->alfa)->create([
            'created_by' => $this->user->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 567,
        ]);
        EconomicTransaction::factory()->forHousehold($this->alfa)->income()->create([
            'created_by' => $this->user->id,
            'amount_minor' => 99999,
        ]);
        EconomicTransaction::factory()->forHousehold($this->beta)->create([
            'created_by' => $this->user->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 1023,
        ]);
        EconomicTransaction::factory()->private()->create([
            'created_by' => $this->user->id,
            'type' => TransactionType::Expense,
            'amount_minor' => 55555,
        ]);

        $this->actingAs($this->user)
            ->get(route('households.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/Index')
                ->has('households', 2)
                ->where('households.0.id', $this->alfa->id)
                ->where('households.0.icon', 'sparkles')
                ->where('households.0.tags', [
                    ['id' => $familia->id, 'name' => 'Familia', 'slug' => 'familia'],
                ])
                ->where('households.0.stats', [
                    'shopping_items' => 3,
                    'recipes' => 2,
                    'expenses_total' => 18.01,
                ])
                ->where('households.1.id', $this->beta->id)
                ->where('households.1.icon', null)
                ->where('households.1.tags', [
                    ['id' => $viajes->id, 'name' => 'Viajes', 'slug' => 'viajes'],
                ])
                ->where('households.1.stats', [
                    'shopping_items' => 1,
                    'recipes' => 1,
                    'expenses_total' => 10.23,
                ]));
    }
}
