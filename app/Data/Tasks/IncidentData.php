<?php

namespace App\Data\Tasks;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class IncidentData
{
    /**
     * @param  list<UploadedFile>  $photos
     * @param  array<string, mixed>|null  $correctiveTask
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public Carbon $detectedOn,
        public IncidentSeverity $severity,
        public IncidentOperationalStatus $operationalStatus,
        public ?string $inventoryItemId,
        public ?string $locationId,
        public array $photos,
        public bool $createCorrectiveTask,
        public ?array $correctiveTask,
        public ?string $historyNote,
        public ?int $costMinor,
        public ?string $currency,
        public ?TaskEconomyLinkData $economyLink,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $photos = [];
        foreach ((array) ($data['photos'] ?? []) as $photo) {
            if ($photo instanceof UploadedFile) {
                $photos[] = $photo;
            }
        }

        $corrective = $data['corrective_task'] ?? null;

        return new self(
            title: trim((string) ($data['title'] ?? '')),
            description: isset($data['description']) ? (string) $data['description'] : null,
            detectedOn: isset($data['detected_on']) && $data['detected_on'] !== ''
                ? Carbon::parse((string) $data['detected_on'])->startOfDay()
                : Carbon::now()->startOfDay(),
            severity: isset($data['severity']) && is_string($data['severity']) && $data['severity'] !== ''
                ? IncidentSeverity::from($data['severity'])
                : IncidentSeverity::Medium,
            operationalStatus: isset($data['operational_status']) && is_string($data['operational_status']) && $data['operational_status'] !== ''
                ? IncidentOperationalStatus::from($data['operational_status'])
                : IncidentOperationalStatus::Working,
            inventoryItemId: isset($data['inventory_item_id']) && $data['inventory_item_id'] !== '' ? (string) $data['inventory_item_id'] : null,
            locationId: isset($data['location_id']) && $data['location_id'] !== '' ? (string) $data['location_id'] : null,
            photos: $photos,
            createCorrectiveTask: (bool) ($data['create_corrective_task'] ?? false),
            correctiveTask: is_array($corrective) ? $corrective : null,
            historyNote: isset($data['history_note']) ? (string) $data['history_note'] : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            economyLink: TaskEconomyLinkData::fromArray([
                'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
                'new_expense' => $data['new_expense'] ?? null,
            ]),
        );
    }
}
