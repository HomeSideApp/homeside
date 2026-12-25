<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use Illuminate\Support\Carbon;

final readonly class InventoryMaintenanceTaskData
{
    public function __construct(
        public string $name,
        public InventoryMaintenanceFrequency $frequency,
        public ?int $intervalValue,
        public ?InventoryIntervalUnit $intervalUnit,
        public ?Carbon $nextDueAt,
        public ?string $responsibleMemberId,
        public int $reminderDaysBefore,
        public ?string $notes,
        public bool $isActive,
        public bool $nextDueProvided,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $nextDueProvided = array_key_exists('next_due_at', $data) && $data['next_due_at'] !== null && $data['next_due_at'] !== '';

        return new self(
            name: trim((string) $data['name']),
            frequency: InventoryMaintenanceFrequency::from((string) $data['frequency']),
            intervalValue: isset($data['interval_value']) ? (int) $data['interval_value'] : null,
            intervalUnit: isset($data['interval_unit']) ? InventoryIntervalUnit::from((string) $data['interval_unit']) : null,
            nextDueAt: $nextDueProvided ? Carbon::parse($data['next_due_at']) : null,
            responsibleMemberId: isset($data['responsible_member_id']) ? (string) $data['responsible_member_id'] : null,
            reminderDaysBefore: (int) ($data['reminder_days_before'] ?? 7),
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            nextDueProvided: $nextDueProvided,
        );
    }
}
