<?php

namespace Tests\Feature\Api\V1\Inventory;

use Laravel\Sanctum\Sanctum;

class InventoryCategoryPaginationApiTest extends InventoryApiTestCase
{
    public function test_api_categories_index_returns_paginated_shape_with_search(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $household->inventoryCategories()->delete();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeCategory($household, [
                'name' => sprintf('Categoría %02d', $i),
                'sort_order' => $i,
                'kind' => $i === 12 ? 'consumable' : 'object',
            ]);
        }
        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.households.inventory.categories.index', $household))
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.from', 1)
            ->assertJsonPath('meta.to', 10)
            ->assertJsonStructure(['data', 'links' => ['first', 'last', 'prev', 'next'], 'meta']);

        $this->getJson(route('api.v1.households.inventory.categories.index', [
            'household' => $household,
            'per_page' => 5,
            'page' => 3,
        ]))->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.from', 11)
            ->assertJsonPath('meta.to', 12);

        $this->getJson(route('api.v1.households.inventory.categories.index', [
            'household' => $household,
            'search' => 'consu',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'consumable');

        $this->getJson(route('api.v1.households.inventory.categories.index', [
            'household' => $household,
            'per_page' => 500,
        ]))->assertStatus(422)->assertJsonValidationErrors('per_page');
    }
}
