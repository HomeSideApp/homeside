<?php

namespace App\Data\Inventory;

use Illuminate\Support\Carbon;

final readonly class InventoryWarrantyData
{
    public function __construct(
        public string $name,
        public ?string $provider,
        public ?Carbon $startsAt,
        public ?Carbon $expiresAt,
        public ?string $coverageTerms,
        public int $reminderDaysBefore,
        public bool $isActive,
        public ?string $documentId,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: trim((string) $data['name']),
            provider: isset($data['provider']) ? (string) $data['provider'] : null,
            startsAt: isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : null,
            expiresAt: isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            coverageTerms: isset($data['coverage_terms']) ? (string) $data['coverage_terms'] : null,
            reminderDaysBefore: (int) ($data['reminder_days_before'] ?? 30),
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            documentId: isset($data['document_id']) ? (string) $data['document_id'] : null,
        );
    }
}
