<?php

namespace App\Actions\Inventory;

use App\Enums\Inventory\InventoryDocumentKind;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded PDF or image document on the private local disk under the inventory item folder.
 */
final class UploadInventoryDocument
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/heic'];

    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(
        InventoryItem $item,
        UploadedFile $file,
        InventoryDocumentKind $kind,
        ?string $title,
        User $actor,
    ): InventoryDocument {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'file' => __('inventory.validation.document_type'),
            ]);
        }
        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => __('inventory.validation.document_too_large'),
            ]);
        }

        return DB::transaction(function () use ($item, $file, $kind, $title, $actor, $household, $mime): InventoryDocument {
            $extension = Str::lower($file->getClientOriginalExtension() ?: 'bin');
            $directory = 'inventory/'.$household->id.'/'.$item->id;
            $filename = Str::uuid().'.'.$extension;
            $path = $file->storeAs($directory, $filename, 'local');

            $document = InventoryDocument::query()->create([
                'inventory_item_id' => $item->id,
                'kind' => $kind,
                'title' => $title !== null && trim($title) !== '' ? trim($title) : $file->getClientOriginalName(),
                'disk' => 'local',
                'path' => $path !== false ? $path : $directory.'/'.$filename,
                'mime' => $mime,
                'size' => (int) $file->getSize(),
                'uploaded_by' => $actor->id,
            ]);

            $this->activity->execute($household, $item, 'document.uploaded', $actor, __('inventory.activity.document_uploaded', [
                'item' => $item->name,
                'title' => $document->title,
            ]), ['document_id' => $document->id, 'kind' => $kind->value]);

            return $document->refresh()->load('uploader');
        });
    }
}
