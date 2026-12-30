<?php

namespace App\Data\Tasks;

use App\Enums\Tasks\TaskRescheduleScope;
use Illuminate\Support\Carbon;

final readonly class TaskRescheduleData
{
    public function __construct(
        public ?string $occurrenceId,
        public Carbon $dueDate,
        public ?string $dueTime,
        public TaskRescheduleScope $scope,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $time = $data['due_time'] ?? null;
        if (is_string($time) && trim($time) !== '') {
            $time = trim($time);
            if (strlen($time) === 5) {
                $time .= ':00';
            }
        } else {
            $time = null;
        }

        return new self(
            occurrenceId: isset($data['occurrence_id']) ? (string) $data['occurrence_id'] : null,
            dueDate: Carbon::parse((string) $data['due_date'])->startOfDay(),
            dueTime: $time,
            scope: isset($data['scope']) && is_string($data['scope']) && $data['scope'] !== ''
                ? TaskRescheduleScope::from($data['scope'])
                : TaskRescheduleScope::Single,
        );
    }
}
