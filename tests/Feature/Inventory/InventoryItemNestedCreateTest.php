<?php

namespace Tests\Feature\Inventory;

use App\Models\EconomicDocument;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryItemPhoto;
use App\Models\ShoppingList;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryItemNestedCreateTest extends InventoryWebTestCase
{
    public function test_create_item_saves_all_nested_details_photos_and_documents_in_one_request(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/factura.pdf', 'pdf-bytes');
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $category = InventoryCategory::query()->where('slug', 'tools')->firstOrFail();
        $related = $this->makeItem($household, $user, ['name' => 'Broca', 'quantity' => 1]);
        $list = ShoppingList::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'name' => 'Compra semanal',
        ]);
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'disk' => 'local',
            'path' => 'economy/documents/factura.pdf',
            'original_filename' => 'factura.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);

        $response = $this->actingAs($user)->post(route('households.inventory.items.store', $household), [
            'name' => 'Taladro',
            'category_id' => $category->id,
            'quantity' => 2,
            'unit' => 'unit',
            'location_id' => $root->id,
            'warranties' => [[
                'name' => 'Garantía Bosch',
                'provider' => 'Bosch',
                'starts_at' => '2026-01-01',
                'expires_at' => '2027-01-01',
                'coverage_terms' => 'Cobertura completa',
                'reminder_days_before' => 30,
                'is_active' => true,
            ]],
            'maintenance_tasks' => [[
                'name' => 'Limpieza de filtros',
                'frequency' => 'custom',
                'interval_value' => 6,
                'interval_unit' => 'month',
                'next_due_at' => '2026-06-01',
                'responsible_member_id' => null,
                'reminder_days_before' => 7,
                'notes' => 'Cambiar filtro',
                'is_active' => true,
            ]],
            'restock_rule' => [
                'min_quantity' => 1,
                'target_quantity' => 4,
                'warning_threshold' => 1,
                'default_shopping_list_id' => $list->id,
                'alerts_enabled' => true,
                'auto_add_to_shopping_list' => true,
            ],
            'relations' => [[
                'related_item_id' => $related->id,
                'type' => 'consumable',
                'quantity' => 1,
                'replacement_interval_days' => 90,
                'notes' => 'Broca de repuesto',
            ]],
            'linked_documents' => [[
                'linked_document_type' => 'economic_document',
                'linked_document_id' => $economicDocument->id,
                'kind' => 'invoice',
                'title' => 'Factura compra',
            ]],
            'photos' => [
                UploadedFile::fake()->image('front.jpg', 400, 300),
                UploadedFile::fake()->image('back.png', 400, 300),
            ],
            'documents' => [
                UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('garantia.jpg', 100, 'image/jpeg'),
            ],
            'document_meta' => [
                ['kind' => 'manual', 'title' => 'Manual de uso'],
                ['kind' => 'invoice', 'title' => 'Justificante de compra'],
            ],
        ]);

        $item = InventoryItem::query()->where('household_id', $household->id)->where('name', 'Taladro')->firstOrFail();
        $response->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.item_created')]);

        $this->assertSame($category->id, $item->category_id);
        $this->assertSame(1, $item->warranties()->count());
        $warranty = $item->warranties()->firstOrFail();
        $this->assertSame('Garantía Bosch', $warranty->name);
        $this->assertSame('2027-01-01', $warranty->expires_at?->toDateString());

        $this->assertSame(1, $item->maintenanceTasks()->count());
        $task = $item->maintenanceTasks()->firstOrFail();
        $this->assertSame('Limpieza de filtros', $task->name);
        $this->assertSame(6, $task->interval_value);
        $this->assertSame('month', $task->interval_unit?->value);
        $this->assertSame('2026-06-01', $task->next_due_at?->toDateString());

        $rule = $item->restockRule()->firstOrFail();
        $this->assertSame(1.0, (float) $rule->min_quantity);
        $this->assertSame(4.0, (float) $rule->target_quantity);
        $this->assertSame($list->id, $rule->default_shopping_list_id);

        $this->assertSame(1, $item->itemRelations()->count());
        $relation = $item->itemRelations()->firstOrFail();
        $this->assertSame($related->id, $relation->related_item_id);
        $this->assertSame('consumable', $relation->type->value);
        $this->assertSame(90, $relation->replacement_interval_days);

        $this->assertSame(3, $item->documents()->count());
        $linked = $item->documents()->whereNotNull('linked_document_id')->firstOrFail();
        $this->assertSame('Factura compra', $linked->title);
        $this->assertSame($economicDocument->id, $linked->linked_document_id);
        $manual = $item->documents()->whereNotNull('path')->whereNull('linked_document_id')->where('kind', 'manual')->firstOrFail();
        $this->assertSame('Manual de uso', $manual->title);
        Storage::disk('local')->assertExists($manual->path);
        $invoiceImage = $item->documents()->where('title', 'Justificante de compra')->firstOrFail();
        $this->assertSame('invoice', $invoiceImage->kind->value);
        Storage::disk('local')->assertExists($invoiceImage->path);

        $photos = InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $photos);
        $this->assertTrue($photos[0]->is_primary);
        $this->assertFalse($photos[1]->is_primary);
        Storage::disk('local')->assertExists($photos[0]->path);
        Storage::disk('local')->assertExists($photos[1]->path);

        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'item.created', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'warranty.created', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'maintenance_task.created', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'relation.created', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'document.linked', 'subject_id' => $item->id]);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'photo.uploaded', 'subject_id' => $item->id]);

        $this->actingAs($user)->get(route('households.inventory.items.show', [$household, $item]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Items/Show')
                ->where('item.id', $item->id)
                ->has('item.warranties', 1)
                ->has('item.maintenance_tasks', 1)
                ->has('item.relations', 1)
                ->has('item.documents', 3)
                ->has('item.photos', 2)
                ->where('item.restock_rule.min_quantity', 1)
            );
    }

    public function test_child_action_validation_errors_are_indexed_and_roll_back_the_whole_item(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminHousehold();
        $before = InventoryItem::query()->count();

        $response = $this->actingAs($user)->from(route('households.inventory.items.create', $household))
            ->post(route('households.inventory.items.store', $household), [
                'name' => 'Taladro inválido',
                'quantity' => 1,
                'unit' => 'unit',
                'warranties' => [[
                    'name' => 'Garantía inválida',
                    'starts_at' => '2026-01-01',
                    'expires_at' => '2026-01-01',
                ]],
            ]);

        $response->assertRedirect(route('households.inventory.items.create', $household));
        $response->assertSessionHasErrors('warranties.0.expires_at');
        $this->assertSame($before, InventoryItem::query()->count());
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Taladro inválido']);
        $this->assertDatabaseCount('inventory_warranties', 0);
        $this->assertDatabaseMissing('inventory_activity_log', ['type' => 'item.created']);
    }

    public function test_request_validation_reports_indexed_relation_and_document_errors_without_creating_item(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeAdminHousehold();
        [$otherHousehold, $otherUser] = $this->makeAdminHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser, ['name' => 'Ajeno']);

        $response = $this->actingAs($user)->from(route('households.inventory.items.create', $household))
            ->post(route('households.inventory.items.store', $household), [
                'name' => 'Inválido',
                'quantity' => 1,
                'relations' => [[
                    'related_item_id' => $foreignItem->id,
                    'type' => 'consumable',
                ]],
                'documents' => [
                    UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
                ],
            ]);

        $response->assertSessionHasErrors('relations.0.related_item_id');
        $response->assertSessionHasErrors('documents.0');
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Inválido']);
    }
}
