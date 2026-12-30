<?php

namespace App\Data\Tasks;

use App\Enums\IncidentOperationalStatus;
use Illuminate\Support\Carbon;

final readonly class ResolveIncidentData
{
    public function __construct(
        public ?string $resolutionNotes,
        public ?Carbon $resolvedAt,
        public ?int $costMinor,
        public ?string $currency,
        public ?IncidentOperationalStatus $operationalStatus,
        public ?TaskEconomyLinkData $economyLink,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            resolutionNotes: isset($data['resolution_notes']) ? (string) $data['resolution_notes'] : null,
            resolvedAt: isset($data['resolved_at']) && $data['resolved_at'] !== '' ? Carbon::parse((string) $data['resolved_at']) : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            operationalStatus: isset($data['operational_status']) && is_string($data['operational_status']) && $data['operational_status'] !== ''
                ? IncidentOperationalStatus::from($data['operational_status'])
                : null,
            economyLink: TaskEconomyLinkData::fromArray([
                'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
                'new_expense' => $data['new_expense'] ?? null,
            ]),
        );
    }
}
