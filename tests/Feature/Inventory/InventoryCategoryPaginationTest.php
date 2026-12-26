<?php

namespace Tests\Feature\Inventory;

use Inertia\Testing\AssertableInertia as Assert;

class InventoryCategoryPaginationTest extends InventoryWebTestCase
{
    public function test_categories_page_returns_paginated_shape_ordering_and_search(): void
    {
        [$household, $user] = $this->makeAdminHousehold();
        $household->inventoryCategories()->delete();

        $beta = $this->makeCategory($household, ['name' => 'Beta', 'sort_order' => 2, 'kind' => 'object']);
        $zeta = $this->makeCategory($household, ['name' => 'Zeta', 'sort_order' => 1, 'kind' => 'object']);
        $alfa = $this->makeCategory($household, ['name' => 'Alfa', 'sort_order' => 1, 'kind' => 'object']);
        $consumable = $this->makeCategory($household, ['name' => 'Menaje', 'sort_order' => 3, 'kind' => 'consumable']);

        $this->actingAs($user)->get(route('households.inventory.categories.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Categories/Index')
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
                ->where('can.admin', true)
            );

        $this->actingAs($user)->get(route('households.inventory.categories.index', [
            'household' => $household,
            'search' => 'consu',
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.id', $consumable->id)
            ->where('filters.search', 'consu')
        );

        $this->actingAs($user)->get(route('households.inventory.categories.index', [
            'household' => $household,
            'search' => 'mena',
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.id', $consumable->id)
        );
    }

    public function test_categories_page_supports_server_pagination_and_caps_per_page(): void
    {
        [$household, $user] = $this->makeAdminHousehold();
        $household->inventoryCategories()->delete();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeCategory($household, [
                'name' => sprintf('Categoría %02d', $i),
                'sort_order' => $i,
            ]);
        }

        $this->actingAs($user)->get(route('households.inventory.categories.index', [
            'household' => $household,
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

        $this->actingAs($user)->get(route('households.inventory.categories.index', [
            'household' => $household,
            'per_page' => 500,
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('filters.per_page', 100)
            ->where('categories.meta.per_page', 100)
        );
    }
}
