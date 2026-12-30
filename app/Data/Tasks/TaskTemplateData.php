<?php

namespace App\Data\Tasks;

use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;

final readonly class TaskTemplateData
{
    /**
     * @param  list<TaskTemplateItemData>  $items
     */
    public function __construct(
        public string $name,
        public ?string $description,
        public ?TaskCategory $category,
        public ?string $suggestedFrequency,
        public ?RecurrenceFrequency $recurrenceFrequency,
        public ?int $recurrenceInterval,
        public array $items,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $items = [];
        foreach ((array) ($data['items'] ?? []) as $index => $item) {
            if (is_array($item)) {
                $items[] = TaskTemplateItemData::fromArray($item, $index);
            }
        }

        return new self(
            name: trim((string) ($data['name'] ?? '')),
            description: isset($data['description']) ? (string) $data['description'] : null,
            category: isset($data['category']) && is_string($data['category']) && $data['category'] !== ''
                ? TaskCategory::from($data['category'])
                : null,
            suggestedFrequency: isset($data['suggested_frequency']) ? (string) $data['suggested_frequency'] : null,
            recurrenceFrequency: isset($data['recurrence_frequency']) && is_string($data['recurrence_frequency']) && $data['recurrence_frequency'] !== ''
                ? RecurrenceFrequency::from($data['recurrence_frequency'])
                : null,
            recurrenceInterval: isset($data['recurrence_interval']) ? (int) $data['recurrence_interval'] : null,
            items: $items,
        );
    }
}
