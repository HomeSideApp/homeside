<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\DeleteInventoryDocument;
use App\Actions\Inventory\LinkInventoryDocument;
use App\Actions\Inventory\UploadInventoryDocument;
use App\Data\Inventory\LinkInventoryDocumentData;
use App\Enums\Inventory\InventoryDocumentKind;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteInventoryDocumentRequest;
use App\Http\Requests\Inventory\LinkInventoryDocumentRequest;
use App\Http\Requests\Inventory\UploadInventoryDocumentRequest;
use App\Http\Resources\Inventory\InventoryDocumentResource;
use App\Models\Household;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentController extends Controller
{
    use InteractsWithInventoryApi;

    public function store(
        UploadInventoryDocumentRequest $request,
        Household $household,
        InventoryItem $item,
        UploadInventoryDocument $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $validated = $request->validated();
        $document = $action->execute(
            $item,
            $request->file('file'),
            InventoryDocumentKind::from((string) $validated['kind']),
            isset($validated['title']) ? (string) $validated['title'] : null,
            $this->authenticatedUser($request),
        );
        $document->load(['item', 'uploader']);

        return InventoryDocumentResource::make($document)->response()->setStatusCode(201);
    }

    public function link(
        LinkInventoryDocumentRequest $request,
        Household $household,
        InventoryItem $item,
        LinkInventoryDocument $action,
    ): JsonResponse {
        $this->assertHouseholdMatches($household, $item->household_id);
        $document = $action->execute(
            $item,
            LinkInventoryDocumentData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );
        $document->load(['item', 'uploader']);

        return InventoryDocumentResource::make($document)->response()->setStatusCode(201);
    }

    public function destroy(
        DeleteInventoryDocumentRequest $request,
        Household $household,
        InventoryDocument $document,
        DeleteInventoryDocument $action,
    ): Response {
        abort_unless($document->item->household_id === $household->id, 404);
        $action->execute($document, $this->authenticatedUser($request));

        return response()->noContent();
    }

    public function file(Household $household, InventoryDocument $document): StreamedResponse
    {
        abort_unless($document->item->household_id === $household->id, 404);
        $disk = Storage::disk($document->disk);
        abort_unless($disk->exists($document->path), 404);

        return $disk->download(
            $document->path,
            $document->title !== null && $document->title !== '' ? $document->title : basename($document->path),
            ['Content-Type' => $document->mime ?? 'application/octet-stream'],
        );
    }
}
