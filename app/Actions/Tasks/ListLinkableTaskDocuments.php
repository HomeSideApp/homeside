<?php

namespace App\Actions\Tasks;

use App\Actions\Inventory\ListLinkableInventoryDocuments;
use App\Models\Household;
use App\Models\User;

/**
 * Lists household economy documents and transaction attachments that can be
 * linked to a task or execution without duplicating files.
 */
final class ListLinkableTaskDocuments
{
    public function __construct(private readonly ListLinkableInventoryDocuments $documents) {}

    /**
     * @return list<array{linked_document_type: string, linked_document_id: string, title: string, subtitle: string|null, mime: string|null, size: int|null, date: string|null}>
     */
    public function execute(Household|string $household, ?User $actor = null): array
    {
        return $this->documents->execute($household, $actor);
    }
}
