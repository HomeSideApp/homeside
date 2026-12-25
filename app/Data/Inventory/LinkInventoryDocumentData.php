<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryDocumentKind;

final readonly class LinkInventoryDocumentData
{
    public function __construct(
        public string $linkedDocumentType,
        public string $linkedDocumentId,
        public InventoryDocumentKind $kind,
        public ?string $title,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            linkedDocumentType: (string) $data['linked_document_type'],
            linkedDocumentId: (string) $data['linked_document_id'],
            kind: isset($data['kind']) ? InventoryDocumentKind::from((string) $data['kind']) : InventoryDocumentKind::Other,
            title: isset($data['title']) ? (string) $data['title'] : null,
        );
    }
}
