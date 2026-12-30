<?php

namespace App\Data\Tasks;

final readonly class TaskChecklistStepData
{
    public function __construct(
        public ?string $id,
        public string $title,
        public ?string $instructions,
        public ?string $assignedMemberId,
        public ?int $estimatedMinutes,
        public bool $isRequired,
        public int $position,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $position = 0): self
    {
        return new self(
            id: isset($data['id']) ? (string) $data['id'] : null,
            title: trim((string) ($data['title'] ?? '')),
            instructions: isset($data['instructions']) ? (string) $data['instructions'] : null,
            assignedMemberId: isset($data['assigned_member_id']) ? (string) $data['assigned_member_id'] : null,
            estimatedMinutes: isset($data['estimated_minutes']) ? (int) $data['estimated_minutes'] : null,
            isRequired: (bool) ($data['is_required'] ?? false),
            position: isset($data['position']) ? (int) $data['position'] : $position,
        );
    }

    /** @return array<string, mixed> */
    public function toModelAttributes(): array
    {
        return [
            'title' => $this->title,
            'instructions' => $this->instructions,
            'assigned_member_id' => $this->assignedMemberId,
            'estimated_minutes' => $this->estimatedMinutes,
            'is_required' => $this->isRequired,
            'position' => $this->position,
        ];
    }
}
