<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\EconomicDocument;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\ShoppingList;
use Laravel\Sanctum\Sanctum;

class InventoryItemNestedCreateApiTest extends InventoryApiTestCase
{
    public function test_api_store_creates_nested_details_in_one_request(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $category = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();
        $related = $this->makeItem($household, $user, ['name' => 'Broca', 'quantity' => 1]);
        $list = ShoppingList::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'name' => 'Compra API',
        ]);
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'disk' => 'local',
            'path' => 'economy/documents/api.pdf',
            'original_filename' => 'api.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => 'Taladro API',
            'category_id' => $category->id,
            'quantity' => 2,
            'unit' => 'unit',
            'warranties' => [[
                'name' => 'Garantía API',
                'starts_at' => '2026-01-01',
                'expires_at' => '2027-01-01',
                'reminder_days_before' => 15,
            ]],
            'maintenance_tasks' => [[
                'name' => 'Revisión API',
                'frequency' => 'monthly',
                'reminder_days_before' => 5,
            ]],
            'restock_rule' => [
                'min_quantity' => 1,
                'target_quantity' => 3,
                'default_shopping_list_id' => $list->id,
                'alerts_enabled' => true,
                'auto_add_to_shopping_list' => false,
            ],
            'relations' => [[
                'related_item_id' => $related->id,
                'type' => 'accessory',
                'quantity' => 1,
            ]],
            'linked_documents' => [[
                'linked_document_type' => 'economic_document',
                'linked_document_id' => $economicDocument->id,
                'kind' => 'invoice',
                'title' => 'Factura API',
            ]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Taladro API')
            ->assertJsonCount(1, 'data.warranties')
            ->assertJsonPath('data.warranties.0.name', 'Garantía API')
            ->assertJsonCount(1, 'data.maintenance_tasks')
            ->assertJsonPath('data.maintenance_tasks.0.name', 'Revisión API')
            ->assertJsonPath('data.restock_rule.min_quantity', 1)
            ->assertJsonCount(1, 'data.relations')
            ->assertJsonPath('data.relations.0.related_item_id', $related->id)
            ->assertJsonCount(1, 'data.documents')
            ->assertJsonPath('data.documents.0.title', 'Factura API');

        $item = InventoryItem::query()->where('household_id', $household->id)->where('name', 'Taladro API')->firstOrFail();
        $this->assertSame(1, $item->warranties()->count());
        $this->assertSame(1, $item->maintenanceTasks()->count());
        $this->assertSame(1, $item->itemRelations()->count());
        $this->assertSame(1, $item->documents()->count());
        $this->assertNotNull($item->restockRule);
    }

    public function test_api_store_returns_indexed_child_errors_and_rolls_back(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.inventory.items.store', $household), [
            'name' => 'Taladro API inválido',
            'quantity' => 1,
            'warranties' => [[
                'name' => 'Garantía inválida',
                'starts_at' => '2026-01-01',
                'expires_at' => '2026-01-01',
            ]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors('warranties.0.expires_at');

        $this->assertDatabaseMissing('inventory_items', ['name' => 'Taladro API inválido']);
    }
}
