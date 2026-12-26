<?php

namespace App\Actions\Inventory;

use App\Models\EconomicDocument;
use App\Models\EconomicTransactionAttachment;
use App\Models\Household;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lists household economic documents and transaction attachments that can be linked
 * as inventory documents without duplicating the files.
 */
final class ListLinkableInventoryDocuments
{
    public function __construct(private readonly InventoryGuard $guard) {}

    /**
     * @return list<array{linked_document_type: string, linked_document_id: string, title: string, subtitle: string|null, mime: string|null, size: int|null, date: string|null}>
     */
    public function execute(Household|string $household, ?User $actor = null): array
    {
        $householdModel = $this->guard->resolveHousehold($household);
        if ($actor !== null) {
            $this->guard->assertRead($actor, $householdModel);
        }

        $candidates = [];
        $documentSourceLabel = __('inventory.document_sources.economic_document');

        foreach (EconomicDocument::query()
            ->where('household_id', $householdModel->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get() as $document) {
            $candidates[] = [
                'linked_document_type' => 'economic_document',
                'linked_document_id' => $document->id,
                'title' => $document->original_filename,
                'subtitle' => is_string($documentSourceLabel) ? $documentSourceLabel : null,
                'mime' => $document->mime_type,
                'size' => (int) $document->size,
                'date' => $this->dateString($document->getAttribute('created_at')),
            ];
        }

        foreach (EconomicTransactionAttachment::query()
            ->whereHas('transaction', function (Builder $query) use ($householdModel, $actor): void {
                $query->where('household_id', $householdModel->id);
                if ($actor !== null) {
                    $query->visibleToMember($actor->id);
                }
            })
            ->with('transaction')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get() as $attachment) {
            $candidates[] = [
                'linked_document_type' => 'economic_transaction_attachment',
                'linked_document_id' => $attachment->id,
                'title' => $attachment->original_filename,
                'subtitle' => $attachment->transaction->title,
                'mime' => $attachment->mime_type,
                'size' => (int) $attachment->size,
                'date' => $this->dateString($attachment->getAttribute('created_at')),
            ];
        }

        usort($candidates, fn (array $left, array $right): int => strcmp((string) $right['date'], (string) $left['date']));

        return $candidates;
    }

    private function dateString(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_string($value) && $value !== '') {
            return substr($value, 0, 10);
        }

        return null;
    }
}
