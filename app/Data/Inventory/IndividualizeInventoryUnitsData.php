<?php

namespace App\Data\Inventory;

final readonly class IndividualizeInventoryUnitsData
{
    public function __construct(
        public int $count,
        public ?string $serialPrefix,
        public ?string $locationId,
        public bool $copyDocuments,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            count: (int) $data['count'],
            serialPrefix: isset($data['serial_prefix']) ? (string) $data['serial_prefix'] : null,
            locationId: isset($data['location_id']) ? (string) $data['location_id'] : null,
            copyDocuments: (bool) ($data['copy_documents'] ?? false),
        );
    }
}
