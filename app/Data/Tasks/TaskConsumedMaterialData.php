<?php

namespace App\Data\Tasks;

final readonly class TaskConsumedMaterialData
{
    public function __construct(
        public ?string $occurrenceMaterialId,
        public ?string $taskMaterialId,
        public ?string $inventoryItemId,
        public ?string $name,
        public float $quantity,
        public ?string $unit,
        public ?int $costMinor,
        public ?string $currency,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            occurrenceMaterialId: isset($data['occurrence_material_id']) ? (string) $data['occurrence_material_id'] : null,
            taskMaterialId: isset($data['task_material_id']) ? (string) $data['task_material_id'] : (isset($data['id']) ? (string) $data['id'] : null),
            inventoryItemId: isset($data['inventory_item_id']) ? (string) $data['inventory_item_id'] : null,
            name: isset($data['name']) && trim((string) $data['name']) !== '' ? trim((string) $data['name']) : null,
            quantity: isset($data['quantity']) ? (float) $data['quantity'] : 1.0,
            unit: isset($data['unit']) ? (string) $data['unit'] : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
        );
    }
}
