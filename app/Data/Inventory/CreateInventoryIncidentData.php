<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryIncidentImpact;
use Illuminate\Support\Carbon;

final readonly class CreateInventoryIncidentData
{
    public function __construct(
        public string $title,
        public Carbon $occurredAt,
        public InventoryIncidentImpact $impact,
        public ?string $description,
        public ?int $costMinor,
        public ?string $currency,
        public ?InventoryEconomyLinkData $economyLink,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            title: trim((string) $data['title']),
            occurredAt: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : Carbon::now(),
            impact: InventoryIncidentImpact::from((string) $data['impact']),
            description: isset($data['description']) ? (string) $data['description'] : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            economyLink: InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
                'new_expense' => $data['new_expense'] ?? null,
            ]),
        );
    }
}
