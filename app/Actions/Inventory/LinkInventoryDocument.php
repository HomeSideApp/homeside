<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\LinkInventoryDocumentData;
use App\Models\EconomicDocument;
use App\Models\EconomicTransactionAttachment;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Links an existing economic document or transaction attachment as an inventory document.
 *
 * The inventory row references the source file metadata (disk/path/mime/size) and stores the
 * polymorphic link, so the original file is not duplicated and deleting the inventory row
 * never removes the economic file.
 */
final class LinkInventoryDocument
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, LinkInventoryDocumentData $data, User $actor): InventoryDocument
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);
        $type = $this->normalizeType($data->linkedDocumentType);

        return DB::transaction(function () use ($item, $data, $actor, $household, $type): InventoryDocument {
            if ($type === EconomicDocument::class) {
                $source = EconomicDocument::query()
                    ->whereKey($data->linkedDocumentId)
                    ->where('household_id', $household->id)
                    ->first();
                if ($source === null) {
                    throw ValidationException::withMessages([
                        'linked_document_id' => __('inventory.validation.document_link_invalid'),
                    ]);
                }
                $disk = $source->disk;
                $path = $source->path;
                $mime = $source->mime_type;
                $size = $source->size;
                $fallbackTitle = $source->original_filename;
            } else {
                $source = EconomicTransactionAttachment::query()
                    ->whereKey($data->linkedDocumentId)
                    ->whereHas('transaction', fn ($query) => $query->where('household_id', $household->id))
                    ->first();
                if ($source === null) {
                    throw ValidationException::withMessages([
                        'linked_document_id' => __('inventory.validation.document_link_invalid'),
                    ]);
                }
                $disk = $source->disk;
                $path = $source->path;
                $mime = $source->mime_type;
                $size = $source->size;
                $fallbackTitle = $source->original_filename;
            }

            $document = InventoryDocument::query()->create([
                'inventory_item_id' => $item->id,
                'kind' => $data->kind,
                'title' => $data->title !== null && trim($data->title) !== '' ? trim($data->title) : $fallbackTitle,
                'disk' => $disk,
                'path' => $path,
                'mime' => $mime,
                'size' => $size,
                'uploaded_by' => $actor->id,
                'linked_document_type' => $type,
                'linked_document_id' => $source->id,
            ]);

            $this->activity->execute($household, $item, 'document.linked', $actor, __('inventory.activity.document_linked', [
                'item' => $item->name,
                'title' => $document->title,
            ]), [
                'document_id' => $document->id,
                'linked_document_type' => $type,
                'linked_document_id' => $source->id,
            ]);

            return $document->refresh()->load('uploader');
        });
    }

    private function normalizeType(string $type): string
    {
        return match ($type) {
            'economic_document', EconomicDocument::class => EconomicDocument::class,
            'economic_transaction_attachment', EconomicTransactionAttachment::class => EconomicTransactionAttachment::class,
            default => throw ValidationException::withMessages([
                'linked_document_type' => __('inventory.validation.document_link_type_invalid'),
            ]),
        };
    }
}
