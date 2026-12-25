<?php

namespace App\Actions\Inventory;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an inventory document row and, when it is an owned upload, its stored file.
 */
final class DeleteInventoryDocument
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryDocument $document, User $actor): void
    {
        $item = $document->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        DB::transaction(function () use ($document, $item, $household, $actor): void {
            $linked = $document->linked_document_id !== null;
            $disk = $document->disk;
            $path = $document->path;
            $title = $document->title;
            $documentId = $document->id;

            $document->delete();

            if (! $linked && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }

            $this->activity->execute($household, $item, 'document.deleted', $actor, __('inventory.activity.document_deleted', [
                'item' => $item->name,
                'title' => $title,
            ]), ['document_id' => $documentId]);
        });
    }
}
