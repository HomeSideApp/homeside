<?php

namespace App\Data\Tasks;

use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskPriority;

final readonly class TaskTemplateItemData
{
    /**
     * @param  list<string>  $steps
     */
    public function __construct(
        public TaskKind $kind,
        public string $title,
        public ?string $description,
        public ?TaskCategory $category,
        public ?TaskPriority $priority,
        public ?TaskMaintenanceType $maintenanceType,
        public ?int $estimatedMinutes,
        public ?string $inventoryItemId,
        public ?string $locationId,
        public ?string $professionalContactId,
        public array $steps,
        public int $position,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $position = 0): self
    {
        $steps = [];
        foreach ((array) ($data['steps'] ?? []) as $step) {
            if (is_string($step) && trim($step) !== '') {
                $steps[] = trim($step);
            } elseif (is_array($step) && isset($step['title']) && trim((string) $step['title']) !== '') {
                $steps[] = trim((string) $step['title']);
            }
        }

        return new self(
            kind: isset($data['kind']) && is_string($data['kind']) && $data['kind'] !== '' ? TaskKind::from($data['kind']) : TaskKind::Task,
            title: trim((string) ($data['title'] ?? '')),
            description: isset($data['description']) ? (string) $data['description'] : null,
            category: isset($data['category']) && is_string($data['category']) && $data['category'] !== '' ? TaskCategory::from($data['category']) : null,
            priority: isset($data['priority']) && is_string($data['priority']) && $data['priority'] !== '' ? TaskPriority::from($data['priority']) : null,
            maintenanceType: isset($data['maintenance_type']) && is_string($data['maintenance_type']) && $data['maintenance_type'] !== ''
                ? TaskMaintenanceType::from($data['maintenance_type'])
                : null,
            estimatedMinutes: isset($data['estimated_minutes']) ? (int) $data['estimated_minutes'] : null,
            inventoryItemId: isset($data['inventory_item_id']) ? (string) $data['inventory_item_id'] : null,
            locationId: isset($data['location_id']) ? (string) $data['location_id'] : null,
            professionalContactId: isset($data['professional_contact_id']) ? (string) $data['professional_contact_id'] : null,
            steps: $steps,
            position: isset($data['position']) ? (int) $data['position'] : $position,
        );
    }
}
