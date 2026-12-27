<?php

namespace Tests\Feature\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Models\InventoryCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryCategoryPaginationTest extends InventoryWebTestCase
{
    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_categories_page_returns_paginated_shape_ordering_and_search(): void
    {
        $admin = $this->makeAdmin();
        InventoryCategory::query()->delete();

        $beta = $this->makeCategory(null, ['name' => 'Beta', 'slug' => 'beta', 'sort_order' => 2, 'kind' => 'object']);
        $zeta = $this->makeCategory(null, ['name' => 'Zeta', 'slug' => 'zeta', 'sort_order' => 1, 'kind' => 'object']);
        $alfa = $this->makeCategory(null, ['name' => 'Alfa', 'slug' => 'alfa', 'sort_order' => 1, 'kind' => 'object']);
        $consumable = $this->makeCategory(null, ['name' => 'Menaje', 'slug' => 'menaje', 'sort_order' => 3, 'kind' => 'consumable']);

        $this->actingAs($admin)->get(route('admin.inventory-categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/InventoryCategories/Index')
                ->has('categories.data', 4)
                ->where('categories.meta.current_page', 1)
                ->where('categories.meta.last_page', 1)
                ->where('categories.meta.per_page', 10)
                ->where('categories.meta.total', 4)
                ->where('categories.meta.from', 1)
                ->where('categories.meta.to', 4)
                ->has('categories.links.first')
                ->has('categories.links.last')
                ->has('categories.links.prev')
                ->has('categories.links.next')
                ->where('categories.data.0.id', $alfa->id)
                ->where('categories.data.1.id', $zeta->id)
                ->where('categories.data.2.id', $beta->id)
                ->where('categories.data.3.id', $consumable->id)
                ->where('filters.search', '')
                ->where('filters.per_page', 10)
                ->where('can_manage', true)
            );

        $this->actingAs($admin)->get(route('admin.inventory-categories.index', ['search' => 'consu']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('categories.data', 1)
                ->where('categories.data.0.id', $consumable->id)
                ->where('filters.search', 'consu')
            );

        $this->actingAs($admin)->get(route('admin.inventory-categories.index', ['search' => 'mena']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('categories.data', 1)
                ->where('categories.data.0.id', $consumable->id)
            );
    }

    public function test_admin_categories_page_supports_server_pagination_and_caps_per_page(): void
    {
        $admin = $this->makeAdmin();
        InventoryCategory::query()->delete();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeCategory(null, [
                'name' => sprintf('Categoría %02d', $i),
                'slug' => sprintf('categoria-%02d', $i),
                'sort_order' => $i,
            ]);
        }

        $this->actingAs($admin)->get(route('admin.inventory-categories.index', [
            'per_page' => 5,
            'page' => 3,
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->has('categories.data', 2)
            ->where('categories.meta.current_page', 3)
            ->where('categories.meta.last_page', 3)
            ->where('categories.meta.per_page', 5)
            ->where('categories.meta.total', 12)
            ->where('categories.meta.from', 11)
            ->where('categories.meta.to', 12)
            ->where('filters.per_page', 5)
        );

        $this->actingAs($admin)->get(route('admin.inventory-categories.index', [
            'per_page' => 500,
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('filters.per_page', 100)
            ->where('categories.meta.per_page', 100)
        );
    }

    public function test_household_users_cannot_access_admin_categories(): void
    {
        [$household, $user] = $this->makeAdminHousehold();
        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        $default = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();

        foreach ([$user, $reader] as $actor) {
            $this->actingAs($actor)->get(route('admin.inventory-categories.index'))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.inventory-categories.store'), ['name' => 'No permitido'])->assertForbidden();
            $this->actingAs($actor)->put(route('admin.inventory-categories.update', $default), ['name' => 'No permitido'])->assertForbidden();
            $this->actingAs($actor)->delete(route('admin.inventory-categories.destroy', $default))->assertForbidden();
        }

        $this->assertDatabaseMissing('inventory_categories', ['name' => 'No permitido']);
        $this->assertSame('tools', $default->refresh()->slug);
    }
}
