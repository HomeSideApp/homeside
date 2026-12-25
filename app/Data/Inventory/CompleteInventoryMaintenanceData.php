<?php

namespace App\Data\Inventory;

use Illuminate\Support\Carbon;

final readonly class CompleteInventoryMaintenanceData
{
    public function __construct(
        public Carbon $completedAt,
        public ?int $costMinor,
        public ?string $currency,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            completedAt: isset($data['completed_at']) ? Carbon::parse($data['completed_at']) : Carbon::now(),
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
