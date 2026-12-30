<?php

namespace App\Data\Tasks;

final readonly class TaskReminderData
{
    public function __construct(
        public string $alertKey,
        public string $householdId,
        public string $householdName,
        public string $taskId,
        public string $occurrenceId,
        public string $title,
        public string $message,
        public string $url,
        public string $dueDate,
        public ?string $dueTime,
        public string $recipientMemberId,
    ) {}

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'type' => 'task_reminder',
            'alert_key' => $this->alertKey,
            'household_id' => $this->householdId,
            'task_id' => $this->taskId,
            'occurrence_id' => $this->occurrenceId,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'due_date' => $this->dueDate,
            'due_time' => $this->dueTime,
        ];
    }
}
