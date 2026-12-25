<?php

namespace App\Data\Inventory;

final readonly class AssignItemsToLocationData
{
    /**
     * @param  list<array{item_id: string, quantity: float|null}>  $items
     */
    public function __construct(
        public array $items,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $items = [];
        foreach ($data['items'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $id = $item['item_id'] ?? $item['id'] ?? null;
            if ($id === null || $id === '') {
                continue;
            }
            $quantity = $item['quantity'] ?? null;
            $items[] = [
                'item_id' => (string) $id,
                'quantity' => $quantity === null || $quantity === '' ? null : (float) $quantity,
            ];
        }

        return new self($items, isset($data['notes']) ? (string) $data['notes'] : null);
    }
}
