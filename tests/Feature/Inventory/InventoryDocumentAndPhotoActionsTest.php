<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\DeleteInventoryDocument;
use App\Actions\Inventory\DeleteInventoryItemPhoto;
use App\Actions\Inventory\LinkInventoryDocument;
use App\Actions\Inventory\SetPrimaryInventoryItemPhoto;
use App\Actions\Inventory\UploadInventoryDocument;
use App\Actions\Inventory\UploadInventoryItemPhoto;
use App\Data\Inventory\LinkInventoryDocumentData;
use App\Enums\Inventory\InventoryDocumentKind;
use App\Models\EconomicDocument;
use App\Models\InventoryItemPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryDocumentAndPhotoActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_upload_and_delete_inventory_document_on_private_local_disk(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Lavadora']);

        $document = app(UploadInventoryDocument::class)->execute(
            $item,
            UploadedFile::fake()->create('manual.pdf', 120, 'application/pdf'),
            InventoryDocumentKind::Manual,
            'Manual de usuario',
            $user,
        );

        $this->assertSame('local', $document->disk);
        $this->assertStringStartsWith('inventory/'.$household->id.'/'.$item->id.'/', $document->path);
        Storage::disk('local')->assertExists($document->path);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'document.uploaded', 'subject_id' => $item->id]);

        app(DeleteInventoryDocument::class)->execute($document, $user);
        Storage::disk('local')->assertMissing($document->path);
        $this->assertDatabaseMissing('inventory_documents', ['id' => $document->id]);

        try {
            app(UploadInventoryDocument::class)->execute(
                $item,
                UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
                InventoryDocumentKind::Other,
                null,
                $user,
            );
            $this->fail('Invalid mime should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        }
    }

    public function test_link_existing_economy_document_keeps_reference_and_protects_source_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('economy/documents/source.pdf', 'content');
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Nevera']);
        $source = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'disk' => 'local',
            'path' => 'economy/documents/source.pdf',
            'original_filename' => 'factura-nevera.pdf',
            'mime_type' => 'application/pdf',
            'size' => 7,
        ]);

        $linked = app(LinkInventoryDocument::class)->execute($item, LinkInventoryDocumentData::fromArray([
            'linked_document_type' => 'economic_document',
            'linked_document_id' => $source->id,
            'kind' => 'invoice',
        ]), $user);

        $this->assertSame(EconomicDocument::class, $linked->linked_document_type);
        $this->assertSame($source->id, $linked->linked_document_id);
        $this->assertSame('economy/documents/source.pdf', $linked->path);
        $this->assertSame('factura-nevera.pdf', $linked->title);

        app(DeleteInventoryDocument::class)->execute($linked, $user);
        Storage::disk('local')->assertExists('economy/documents/source.pdf');

        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();
        $foreign = EconomicDocument::factory()->forHousehold($otherHousehold)->uploadedBy($otherUser)->create();
        try {
            app(LinkInventoryDocument::class)->execute($item, LinkInventoryDocumentData::fromArray([
                'linked_document_type' => 'economic_document',
                'linked_document_id' => $foreign->id,
                'kind' => 'other',
            ]), $user);
            $this->fail('Foreign economic document should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('linked_document_id', $exception->errors());
        }
    }

    public function test_upload_photo_converts_to_webp_and_manages_primary_and_delete(): void
    {
        Storage::fake('local');
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Sofá']);

        $first = app(UploadInventoryItemPhoto::class)->execute(
            $item,
            UploadedFile::fake()->image('sofa.jpg', 1600, 1200),
            $user,
        );
        $this->assertTrue($first->is_primary);
        $this->assertStringEndsWith('.webp', $first->path);
        $this->assertStringStartsWith('inventory/'.$household->id.'/'.$item->id.'/photos/', $first->path);
        Storage::disk('local')->assertExists($first->path);

        $second = app(UploadInventoryItemPhoto::class)->execute(
            $item,
            UploadedFile::fake()->image('sofa2.png', 800, 600),
            $user,
        );
        $this->assertFalse($second->is_primary);

        $primary = app(SetPrimaryInventoryItemPhoto::class)->execute($second, $user);
        $this->assertTrue($primary->is_primary);
        $this->assertFalse($first->fresh()->is_primary);

        app(DeleteInventoryItemPhoto::class)->execute($primary, $user);
        Storage::disk('local')->assertMissing($primary->path);
        $remaining = InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertSame($first->id, $remaining->id);
        $this->assertTrue($remaining->is_primary);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'photo.deleted', 'subject_id' => $item->id]);

    }
}
