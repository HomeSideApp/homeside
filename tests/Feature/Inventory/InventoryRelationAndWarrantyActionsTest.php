<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateInventoryRelation;
use App\Actions\Inventory\CreateInventoryWarranty;
use App\Actions\Inventory\DeleteInventoryRelation;
use App\Actions\Inventory\DeleteInventoryWarranty;
use App\Actions\Inventory\UpdateInventoryWarranty;
use App\Data\Inventory\CreateInventoryRelationData;
use App\Data\Inventory\InventoryWarrantyData;
use App\Models\InventoryDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryRelationAndWarrantyActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_create_and_delete_relation_with_guards(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Cafetera']);
        $related = $this->makeItem($household, $user, ['name' => 'Filtros']);
        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();
        $foreign = $this->makeItem($otherHousehold, $otherUser);

        $relation = app(CreateInventoryRelation::class)->execute($item, CreateInventoryRelationData::fromArray([
            'related_item_id' => $related->id,
            'type' => 'consumable',
            'quantity' => 2,
            'replacement_interval_days' => 90,
            'notes' => 'Cambiar cada 3 meses',
        ]), $user);

        $this->assertSame($related->id, $relation->related_item_id);
        $this->assertSame(90, $relation->replacement_interval_days);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'relation.created', 'subject_id' => $item->id]);

        try {
            app(CreateInventoryRelation::class)->execute($item, CreateInventoryRelationData::fromArray([
                'related_item_id' => $related->id,
                'type' => 'consumable',
            ]), $user);
            $this->fail('Duplicate relation should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('related_item_id', $exception->errors());
        }

        foreach ([['related_item_id' => $item->id, 'type' => 'part_of'], ['related_item_id' => $foreign->id, 'type' => 'spare']] as $payload) {
            try {
                app(CreateInventoryRelation::class)->execute($item, CreateInventoryRelationData::fromArray($payload), $user);
                $this->fail('Invalid relation should fail.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        app(DeleteInventoryRelation::class)->execute($relation, $user);
        $this->assertDatabaseMissing('inventory_item_relations', ['id' => $relation->id]);
    }

    public function test_warranty_crud_and_date_document_validation(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user);
        $otherItem = $this->makeItem($household, $user, ['name' => 'Otro']);
        $document = InventoryDocument::factory()->create(['inventory_item_id' => $item->id]);
        $foreignDocument = InventoryDocument::factory()->create(['inventory_item_id' => $otherItem->id]);

        $warranty = app(CreateInventoryWarranty::class)->execute($item, InventoryWarrantyData::fromArray([
            'name' => 'Garantía Bosch',
            'provider' => 'Bosch',
            'starts_at' => '2026-01-01',
            'expires_at' => '2027-01-01',
            'reminder_days_before' => 30,
            'is_active' => true,
            'document_id' => $document->id,
        ]), $user);

        $this->assertSame($document->id, $warranty->document_id);

        try {
            app(CreateInventoryWarranty::class)->execute($item, InventoryWarrantyData::fromArray([
                'name' => 'Mala',
                'starts_at' => '2026-05-10',
                'expires_at' => '2026-05-09',
            ]), $user);
            $this->fail('Expiry before start should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('expires_at', $exception->errors());
        }

        try {
            app(CreateInventoryWarranty::class)->execute($item, InventoryWarrantyData::fromArray([
                'name' => 'Documento ajeno',
                'document_id' => $foreignDocument->id,
            ]), $user);
            $this->fail('Foreign document should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document_id', $exception->errors());
        }

        $updated = app(UpdateInventoryWarranty::class)->execute($warranty, InventoryWarrantyData::fromArray([
            'name' => 'Garantía extendida',
            'starts_at' => '2026-01-01',
            'expires_at' => '2028-01-01',
            'reminder_days_before' => 15,
            'is_active' => false,
        ]), $user);
        $this->assertSame('Garantía extendida', $updated->name);
        $this->assertFalse($updated->is_active);

        app(DeleteInventoryWarranty::class)->execute($updated, $user);
        $this->assertDatabaseMissing('inventory_warranties', ['id' => $warranty->id]);
    }
}
