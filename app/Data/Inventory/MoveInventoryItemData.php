<?php

namespace App\Data\Inventory;

final readonly class MoveInventoryItemData
{
    /**
     * @param  list<string>  $unitIds
     */
    public function __construct(
        public string $locationId,
        public ?string $fromLocationId,
        public ?float $quantity,
        public bool $quantityProvided,
        public array $unitIds,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $unitIds = [];
        if (isset($data['unit_ids']) && is_array($data['unit_ids'])) {
            foreach ($data['unit_ids'] as $id) {
                if (is_string($id) && $id !== '') {
                    $unitIds[] = $id;
                }
            }
        }
        if (isset($data['unit_id']) && is_string($data['unit_id']) && $data['unit_id'] !== '') {
            $unitIds[] = $data['unit_id'];
        }
        $unitIds = array_values(array_unique($unitIds));

        $quantityProvided = array_key_exists('quantity', $data) && $data['quantity'] !== null && $data['quantity'] !== '';

        return new self(
            locationId: (string) $data['location_id'],
            fromLocationId: isset($data['from_location_id']) ? (string) $data['from_location_id'] : null,
            quantity: $quantityProvided ? (float) $data['quantity'] : null,
            quantityProvided: $quantityProvided,
            unitIds: $unitIds,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
