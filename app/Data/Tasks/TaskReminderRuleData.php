<?php

namespace App\Data\Tasks;

use Illuminate\Support\Carbon;

final readonly class TaskReminderRuleData
{
    /**
     * @param  list<string>  $recipientMemberIds
     */
    public function __construct(
        public ?string $id,
        public ?int $offsetMinutes,
        public ?Carbon $remindAt,
        public bool $isActive,
        public array $recipientMemberIds,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $recipients = $data['recipient_member_ids'] ?? $data['recipients'] ?? [];
        $recipientIds = [];
        foreach ((array) $recipients as $recipient) {
            if (is_string($recipient) && $recipient !== '') {
                $recipientIds[] = $recipient;
            }
        }

        return new self(
            id: isset($data['id']) ? (string) $data['id'] : null,
            offsetMinutes: isset($data['offset_minutes']) ? (int) $data['offset_minutes'] : null,
            remindAt: isset($data['remind_at']) ? Carbon::parse((string) $data['remind_at']) : null,
            isActive: (bool) ($data['is_active'] ?? true),
            recipientMemberIds: array_values(array_unique($recipientIds)),
        );
    }
}
