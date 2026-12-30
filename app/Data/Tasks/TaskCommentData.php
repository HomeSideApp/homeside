<?php

namespace App\Data\Tasks;

final readonly class TaskCommentData
{
    public function __construct(
        public string $body,
        public ?string $parentId,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            body: trim((string) ($data['body'] ?? '')),
            parentId: isset($data['parent_id']) && $data['parent_id'] !== '' ? (string) $data['parent_id'] : null,
        );
    }
}
