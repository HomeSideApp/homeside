<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\EconomicDocument;
use App\Models\InventoryDocument;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryWarranty;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class InventorySubresourcesApiTest extends InventoryApiTestCase
{
    public function test_warranty_crud_and_validation(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Lavadora']);
        Sanctum::actingAs($user);

        $created = $this->postJson(route('api.v1.households.inventory.items.warranties.store', [$household, $item]), [
            'name' => 'Garantía Bosch',
            'provider' => 'Bosch',
            'starts_at' => '2026-01-01',
            'expires_at' => '2028-01-01',
            'reminder_days_before' => 30,
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Garantía Bosch')
            ->assertJsonPath('data.status', 'active');

        $warrantyId = $created->json('data.id');

        $this->postJson(route('api.v1.households.inventory.items.warranties.store', [$household, $item]), [
            'name' => 'Mala',
            'starts_at' => '2026-05-10',
            'expires_at' => '2026-05-09',
        ])->assertStatus(422)->assertJsonValidationErrors('expires_at');

        $this->putJson(route('api.v1.households.inventory.items.warranties.update', [$household, $item, $warrantyId]), [
            'name' => 'Garantía extendida',
            'starts_at' => '2026-01-01',
            'expires_at' => '2028-01-01',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Garantía extendida')
            ->assertJsonPath('data.status', 'inactive');

        $this->deleteJson(route('api.v1.households.inventory.items.warranties.destroy', [$household, $item, $warrantyId]))
            ->assertNoContent();
        $this->assertDatabaseMissing('inventory_warranties', ['id' => $warrantyId]);
        $this->assertSame(0, InventoryWarranty::query()->where('inventory_item_id', $item->id)->count());
    }

    public function test_relations_and_restock_rule_endpoints(): void
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Cafetera']);
        $related = $this->makeItem($household, $user, ['name' => 'Filtros']);
        Sanctum::actingAs($user);

        $relation = $this->postJson(route('api.v1.households.inventory.items.relations.store', [$household, $item]), [
            'related_item_id' => $related->id,
            'type' => 'consumable',
            'quantity' => 2,
            'replacement_interval_days' => 90,
        ])->assertCreated()
            ->assertJsonPath('data.related_item_id', $related->id)
            ->assertJsonPath('data.type', 'consumable');

        $this->postJson(route('api.v1.households.inventory.items.relations.store', [$household, $item]), [
            'related_item_id' => $related->id,
            'type' => 'consumable',
        ])->assertStatus(422)->assertJsonValidationErrors('related_item_id');

        $this->deleteJson(route('api.v1.households.inventory.items.relations.destroy', [$household, $item, $relation->json('data.id')]))
            ->assertNoContent();

        $this->postJson(route('api.v1.households.inventory.items.restock-rule.update', [$household, $item]), [
            'min_quantity' => 1,
            'target_quantity' => 4,
        ])->assertOk()->assertJsonPath('data.min_quantity', 1);

        $this->deleteJson(route('api.v1.households.inventory.items.restock-rule.destroy', [$household, $item]))
            ->assertNoContent();
    }

    public function test_document_and_photo_uploads_links_and_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/source.pdf', 'content');
        [$household, $user] = $this->makeAdminInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Nevera']);
        $source = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'disk' => 'local',
            'path' => 'economy/documents/source.pdf',
            'original_filename' => 'factura-nevera.pdf',
            'mime_type' => 'application/pdf',
            'size' => 7,
        ]);
        Sanctum::actingAs($user);

        $uploaded = $this->post(
            route('api.v1.households.inventory.items.documents.store', [$household, $item]),
            [
                'file' => UploadedFile::fake()->create('manual.pdf', 50, 'application/pdf'),
                'kind' => 'manual',
                'title' => 'Manual de usuario',
            ],
            ['Accept' => 'application/json'],
        )->assertCreated()
            ->assertJsonPath('data.kind', 'manual')
            ->assertJsonPath('data.title', 'Manual de usuario');

        $documentId = $uploaded->json('data.id');
        $this->assertNotNull($uploaded->json('data.file_url'));
        Storage::disk('local')->assertExists('inventory/'.$household->id.'/'.$item->id.'/'.basename((string) InventoryDocument::query()->findOrFail($documentId)->path));

        $this->get(route('api.v1.households.inventory.documents.file', [$household, $documentId]))
            ->assertOk();

        $linked = $this->postJson(route('api.v1.households.inventory.items.documents.link', [$household, $item]), [
            'linked_document_type' => 'economic_document',
            'linked_document_id' => $source->id,
            'kind' => 'invoice',
        ])->assertCreated()
            ->assertJsonPath('data.is_linked', true)
            ->assertJsonPath('data.linked_document_id', $source->id);

        $this->deleteJson(route('api.v1.households.inventory.documents.destroy', [$household, $linked->json('data.id')]))
            ->assertNoContent();
        Storage::disk('local')->assertExists('economy/documents/source.pdf');

        $this->deleteJson(route('api.v1.households.inventory.documents.destroy', [$household, $documentId]))
            ->assertNoContent();
        $this->assertDatabaseMissing('inventory_documents', ['id' => $documentId]);

        $first = $this->post(
            route('api.v1.households.inventory.items.photos.store', [$household, $item]),
            ['photo' => UploadedFile::fake()->image('nevera.jpg', 300, 300)],
            ['Accept' => 'application/json'],
        )->assertCreated()
            ->assertJsonPath('data.is_primary', true);
        $this->assertStringEndsWith('.webp', (string) $first->json('data.path'));

        $second = $this->post(
            route('api.v1.households.inventory.items.photos.store', [$household, $item]),
            ['photo' => UploadedFile::fake()->image('nevera2.png', 300, 300)],
            ['Accept' => 'application/json'],
        )->assertCreated()
            ->assertJsonPath('data.is_primary', false);

        $secondId = $second->json('data.id');
        $this->postJson(route('api.v1.households.inventory.items.photos.primary', [$household, $item, $secondId]))
            ->assertOk()
            ->assertJsonPath('data.is_primary', true);

        $this->assertFalse((bool) InventoryItemPhoto::query()->findOrFail($first->json('data.id'))->is_primary);

        $this->get(route('api.v1.households.inventory.photos.file', [$household, $secondId]))
            ->assertOk();

        $this->deleteJson(route('api.v1.households.inventory.items.photos.destroy', [$household, $item, $secondId]))
            ->assertNoContent();
        $this->assertDatabaseMissing('inventory_item_photos', ['id' => $secondId]);
        $this->assertTrue((bool) InventoryItemPhoto::query()->findOrFail($first->json('data.id'))->is_primary);
    }
}
