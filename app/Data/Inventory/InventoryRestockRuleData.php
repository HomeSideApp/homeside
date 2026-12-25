<?php

namespace App\Data\Inventory;

final readonly class InventoryRestockRuleData
{
    public function __construct(
        public float $minQuantity,
        public ?float $targetQuantity,
        public ?float $warningThreshold,
        public ?string $defaultShoppingListId,
        public bool $alertsEnabled,
        public bool $autoAddToShoppingList,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            minQuantity: (float) $data['min_quantity'],
            targetQuantity: isset($data['target_quantity']) ? (float) $data['target_quantity'] : null,
            warningThreshold: isset($data['warning_threshold']) ? (float) $data['warning_threshold'] : null,
            defaultShoppingListId: isset($data['default_shopping_list_id']) ? (string) $data['default_shopping_list_id'] : null,
            alertsEnabled: array_key_exists('alerts_enabled', $data) ? (bool) $data['alerts_enabled'] : true,
            autoAddToShoppingList: array_key_exists('auto_add_to_shopping_list', $data) ? (bool) $data['auto_add_to_shopping_list'] : true,
        );
    }
}
