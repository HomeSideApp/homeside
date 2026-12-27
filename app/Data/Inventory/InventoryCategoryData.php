<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;

final readonly class InventoryCategoryData
{
    /**
     * @param  list<string>|null  $suggestedBlocks
     */
    public function __construct(
        public ?string $name,
        public ?string $translationKey,
        public ?string $icon,
        public ?string $color,
        public InventoryCategoryKind $kind,
        public ?array $suggestedBlocks,
        public int $sortOrder,
        public bool $nameProvided = true,
        public bool $iconProvided = true,
        public bool $colorProvided = true,
        public bool $kindProvided = true,
        public bool $suggestedBlocksProvided = false,
        public bool $sortOrderProvided = true,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $nameProvided = array_key_exists('name', $data);
        $nameValue = $data['name'] ?? null;
        $suggestedBlocks = null;
        if (array_key_exists('suggested_blocks', $data) && is_array($data['suggested_blocks'])) {
            $suggestedBlocks = array_values(array_filter(
                $data['suggested_blocks'],
                fn (mixed $block): bool => is_string($block),
            ));
        }

        return new self(
            name: $nameValue !== null && trim((string) $nameValue) !== '' ? trim((string) $nameValue) : null,
            translationKey: isset($data['translation_key']) ? (string) $data['translation_key'] : null,
            icon: isset($data['icon']) && $data['icon'] !== '' ? (string) $data['icon'] : null,
            color: isset($data['color']) && $data['color'] !== '' ? (string) $data['color'] : null,
            kind: isset($data['kind']) && $data['kind'] !== ''
                ? InventoryCategoryKind::from((string) $data['kind'])
                : InventoryCategoryKind::Object,
            suggestedBlocks: $suggestedBlocks,
            sortOrder: (int) ($data['sort_order'] ?? 0),
            nameProvided: $nameProvided,
            iconProvided: array_key_exists('icon', $data),
            colorProvided: array_key_exists('color', $data),
            kindProvided: array_key_exists('kind', $data) && $data['kind'] !== null && $data['kind'] !== '',
            suggestedBlocksProvided: array_key_exists('suggested_blocks', $data),
            sortOrderProvided: array_key_exists('sort_order', $data),
        );
    }
}
