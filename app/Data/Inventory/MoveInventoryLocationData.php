<?php

namespace App\Data\Inventory;

final readonly class MoveInventoryLocationData
{
    public function __construct(public ?string $parentId) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(parentId: isset($data['parent_id']) ? (string) $data['parent_id'] : null);
    }
}
