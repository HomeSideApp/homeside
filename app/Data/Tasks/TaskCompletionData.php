<?php

namespace App\Data\Tasks;

use App\Enums\Tasks\TaskResult;
use Illuminate\Support\Carbon;

final readonly class TaskCompletionData
{
    public function __construct(
        public ?string $occurrenceId,
        public ?Carbon $completedAt,
        public ?string $completedByMemberId,
        public ?string $notes,
        public ?TaskResult $result,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data = []): self
    {
        return new self(
            occurrenceId: isset($data['occurrence_id']) ? (string) $data['occurrence_id'] : null,
            completedAt: isset($data['completed_at']) ? Carbon::parse((string) $data['completed_at']) : null,
            completedByMemberId: isset($data['completed_by_member_id']) ? (string) $data['completed_by_member_id'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            result: isset($data['result']) && is_string($data['result']) && $data['result'] !== ''
                ? TaskResult::from($data['result'])
                : null,
        );
    }
}
