<?php

namespace App\Data\Tasks;

final readonly class TaskMaterialData
{
    public function __construct(
        public ?string $id,
        public ?string $inventoryItemId,
        public ?string $name,
        public float $quantity,
        public ?string $unit,
        public ?int $costMinor,
        public ?string $currency,
        public int $position,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $position = 0): self
    {
        return new self(
            id: isset($data['id']) ? (string) $data['id'] : null,
            inventoryItemId: isset($data['inventory_item_id']) ? (string) $data['inventory_item_id'] : null,
            name: isset($data['name']) && trim((string) $data['name']) !== '' ? trim((string) $data['name']) : null,
            quantity: isset($data['quantity']) ? (float) $data['quantity'] : 1.0,
            unit: isset($data['unit']) ? (string) $data['unit'] : null,
            costMinor: isset($data['cost_minor']) ? (int) $data['cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            position: isset($data['position']) ? (int) $data['position'] : $position,
        );
    }

    /** @return array<string, mixed> */
    public function toModelAttributes(string $taskId): array
    {
        return [
            'task_id' => $taskId,
            'inventory_item_id' => $this->inventoryItemId,
            'name' => $this->name ?? '',
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'cost_minor' => $this->costMinor,
            'currency' => $this->currency,
            'position' => $this->position,
        ];
    }
}
