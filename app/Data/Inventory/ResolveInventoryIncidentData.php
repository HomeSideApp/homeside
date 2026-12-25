<?php

namespace App\Data\Inventory;

use Illuminate\Support\Carbon;

final readonly class ResolveInventoryIncidentData
{
    public function __construct(
        public ?string $resolutionNotes,
        public ?int $costMinor,
        public ?string $currency,
        public ?Carbon $resolvedAt,
        public ?InventoryEconomyLinkData $economyLink,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            resolutionNotes: isset($data['resolution_notes']) ? (string) $data['resolution_notes'] : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            resolvedAt: isset($data['resolved_at']) ? Carbon::parse($data['resolved_at']) : null,
            economyLink: InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
                'new_expense' => $data['new_expense'] ?? null,
            ]),
        );
    }
}
