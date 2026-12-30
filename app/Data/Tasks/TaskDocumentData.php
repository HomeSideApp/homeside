<?php

namespace App\Data\Tasks;

use App\Enums\Tasks\TaskDocumentKind;
use Illuminate\Http\UploadedFile;

final readonly class TaskDocumentData
{
    public function __construct(
        public ?UploadedFile $file,
        public ?string $linkedDocumentType,
        public ?string $linkedDocumentId,
        public TaskDocumentKind $kind,
        public ?string $title,
    ) {}

    public static function upload(UploadedFile $file, TaskDocumentKind $kind = TaskDocumentKind::Other, ?string $title = null): self
    {
        return new self($file, null, null, $kind, $title);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): ?self
    {
        $file = $data['file'] ?? null;
        if ($file instanceof UploadedFile) {
            return self::upload(
                $file,
                isset($data['kind']) && is_string($data['kind']) && $data['kind'] !== ''
                    ? TaskDocumentKind::from($data['kind'])
                    : TaskDocumentKind::Other,
                isset($data['title']) ? (string) $data['title'] : null,
            );
        }

        $type = $data['linked_document_type'] ?? null;
        $id = $data['linked_document_id'] ?? null;
        if (! is_string($type) || $type === '' || ! is_string($id) || $id === '') {
            return null;
        }

        return new self(
            null,
            $type,
            $id,
            isset($data['kind']) && is_string($data['kind']) && $data['kind'] !== ''
                ? TaskDocumentKind::from($data['kind'])
                : TaskDocumentKind::Other,
            isset($data['title']) ? (string) $data['title'] : null,
        );
    }

    public function isUpload(): bool
    {
        return $this->file !== null;
    }
}
