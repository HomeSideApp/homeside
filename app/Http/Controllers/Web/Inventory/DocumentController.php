<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\DeleteInventoryDocument;
use App\Actions\Inventory\LinkInventoryDocument;
use App\Actions\Inventory\UploadInventoryDocument;
use App\Data\Inventory\LinkInventoryDocumentData;
use App\Enums\Inventory\InventoryDocumentKind;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteInventoryDocumentRequest;
use App\Http\Requests\Inventory\LinkInventoryDocumentRequest;
use App\Http\Requests\Inventory\UploadInventoryDocumentRequest;
use App\Models\Household;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handles item document uploads, economy-document links, downloads and deletion.
 */
final class DocumentController extends Controller
{
    use InteractsWithInventoryWeb;

    public function store(
        UploadInventoryDocumentRequest $request,
        Household $household,
        InventoryItem $item,
        UploadInventoryDocument $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $validated = $request->validated();
        $action->execute(
            $item,
            $request->file('file'),
            InventoryDocumentKind::from((string) $validated['kind']),
            isset($validated['title']) ? (string) $validated['title'] : null,
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.document_uploaded'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function link(
        LinkInventoryDocumentRequest $request,
        Household $household,
        InventoryItem $item,
        LinkInventoryDocument $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            LinkInventoryDocumentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.document_linked'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteInventoryDocumentRequest $request,
        Household $household,
        InventoryDocument $document,
        DeleteInventoryDocument $action,
    ): RedirectResponse {
        $item = $document->item;
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute($document, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.document_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function file(Household $household, InventoryDocument $document): StreamedResponse
    {
        $item = $document->item;
        $this->assertItemBelongsToHousehold($household, $item);
        $disk = Storage::disk($document->disk);
        abort_unless($disk->exists($document->path), 404);
        $name = $document->title !== null && $document->title !== ''
            ? $document->title
            : basename($document->path);

        return $disk->download($document->path, $name, ['Content-Type' => $document->mime ?? 'application/octet-stream']);
    }
}
