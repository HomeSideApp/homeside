<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Models\EconomicDocument;
use App\Models\InventoryDocument;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryItemUnit;
use App\Models\ListItem;
use App\Models\ShoppingList;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class InventoryWebUploadsQrAndStockTest extends InventoryWebTestCase
{
    public function test_document_upload_link_download_and_delete(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera']);

        $this->actingAs($user)->post(route('households.inventory.items.documents.store', [$household, $item]), [
            'file' => UploadedFile::fake()->create('manual.pdf', 120, 'application/pdf'),
            'kind' => 'manual',
            'title' => 'Manual de uso',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.document_uploaded')]);

        $document = InventoryDocument::query()->where('inventory_item_id', $item->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->assertSame('Manual de uso', $document->title);

        $this->actingAs($user)->get(route('households.inventory.documents.file', [$household, $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $sourcePath = 'economy/documents/factura.pdf';
        Storage::disk('local')->put($sourcePath, 'pdf-bytes');
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'disk' => 'local',
            'path' => $sourcePath,
            'original_filename' => 'factura.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);

        $this->actingAs($user)->post(route('households.inventory.items.documents.link', [$household, $item]), [
            'linked_document_type' => 'economic_document',
            'linked_document_id' => $economicDocument->id,
            'kind' => 'invoice',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.document_linked')]);
        $linked = InventoryDocument::query()
            ->where('inventory_item_id', $item->id)
            ->where('linked_document_id', $economicDocument->id)
            ->firstOrFail();
        $this->assertSame('factura.pdf', $linked->title);

        $this->actingAs($user)->delete(route('households.inventory.documents.destroy', [$household, $document]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.document_deleted')]);
        Storage::disk('local')->assertMissing($document->path);
        Storage::disk('local')->assertExists($sourcePath);
    }

    public function test_photo_upload_primary_file_and_delete(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Sofá']);

        $this->actingAs($user)->post(route('households.inventory.items.photos.store', [$household, $item]), [
            'photo' => UploadedFile::fake()->image('sofa.jpg', 800, 600),
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.photo_uploaded')]);
        $first = InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertTrue($first->is_primary);
        $this->assertStringEndsWith('.webp', $first->path);
        Storage::disk('local')->assertExists($first->path);

        $this->actingAs($user)->get(route('households.inventory.photos.file', [$household, $first]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->actingAs($user)->post(route('households.inventory.items.photos.store', [$household, $item]), [
            'photo' => UploadedFile::fake()->image('sofa2.png', 400, 300),
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $second = InventoryItemPhoto::query()->where('inventory_item_id', $item->id)->whereKeyNot($first->id)->firstOrFail();
        $this->assertFalse($second->is_primary);

        $this->actingAs($user)->post(route('households.inventory.items.photos.primary', [$household, $item, $second]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.photo_primary_set')]);
        $this->assertTrue($second->refresh()->is_primary);
        $this->assertFalse($first->refresh()->is_primary);

        $this->actingAs($user)->delete(route('households.inventory.items.photos.destroy', [$household, $item, $second]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.photo_deleted')]);
        Storage::disk('local')->assertMissing($second->path);
        $this->assertTrue($first->refresh()->is_primary);
    }

    public function test_qr_svg_routes_and_scan_redirects(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $item = $this->makeItem($household, $user, ['name' => 'Bici', 'quantity' => 1]);
        $unit = InventoryItemUnit::factory()->forItem($item)->create(['qr_code' => $item->code.'-01']);
        [$otherHousehold, $otherUser, , $otherRoot] = $this->makeAdminHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser, ['name' => 'Ajena', 'quantity' => 1]);

        foreach ([
            route('households.inventory.items.qr', [$household, $item]),
            route('households.inventory.locations.qr', [$household, $room]),
            route('households.inventory.units.qr', [$household, $unit]),
            route('households.inventory.qr', $household),
        ] as $url) {
            $response = $this->actingAs($user)->get($url);
            $response->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
            $this->assertStringContainsString('<svg', (string) $response->getContent());
        }

        $this->actingAs($user)->get(route('households.inventory.items.qr', [
            'household' => $household,
            'item' => $foreignItem,
            'size' => 320,
        ]))->assertNotFound();

        $this->actingAs($user)->get(route('households.inventory.scan', [
            'household' => $household,
            'code' => $item->code,
        ]))->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $this->actingAs($user)->get(route('households.inventory.scan', [
            'household' => $household,
            'code' => $room->qr_code,
        ]))->assertRedirect(route('households.inventory.locations.show', [$household, $room]));

        $this->actingAs($user)->get(route('households.inventory.scan', [
            'household' => $household,
            'code' => 'homeside://inv/'.$item->code,
        ]))->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $this->actingAs($user)->get(route('households.inventory.scan', [
            'household' => $household,
            'code' => 'UNKNOWN-CODE',
        ]))->assertRedirect(route('households.inventory.index', $household))
            ->assertSessionHasErrors('code');
    }

    public function test_stock_adjustment_redirects_with_toast_and_adds_shopping_list_item(): void
    {
        Notification::fake();
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $list = ShoppingList::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'name' => 'Compra semanal',
        ]);
        $item = $this->makeItem($household, $user, ['name' => 'Papel higiénico', 'quantity' => 5, 'unit' => 'pack']);
        app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 10,
            'warning_threshold' => 3,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        $this->actingAs($user)->post(route('households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => -3,
            'reason' => 'Uso diario',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'message' => __('inventory.toasts.stock_adjusted_added_to_list', ['list' => 'Compra semanal']),
            ]);

        $listItem = ListItem::query()->where('list_id', $list->id)->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertSame('Papel higiénico', $listItem->custom_name);
        $this->assertSame(10.0, (float) $listItem->quantity);
        $this->assertSame(__('inventory.units.pack'), $listItem->unit);
        $this->assertFalse($listItem->is_checked);

        $normal = $this->makeItem($household, $user, ['name' => 'Cable', 'quantity' => 5]);
        $this->actingAs($user)->post(route('households.inventory.items.stock', [$household, $normal]), [
            'mode' => 'delta',
            'quantity' => 2,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $normal]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.stock_adjusted')]);
        $this->assertSame(7.0, (float) $normal->refresh()->quantity);
    }
}
