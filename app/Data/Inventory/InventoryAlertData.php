<?php

namespace App\Data\Inventory;

/**
 * Normalized payload carried by every inventory alert notification.
 */
final readonly class InventoryAlertData
{
    /**
     * @param  array<string, string>  $replacements  Translation placeholders used in title, message and email copy.
     */
    public function __construct(
        public string $type,
        public string $alertKey,
        public string $householdId,
        public string $householdName,
        public string $title,
        public string $message,
        public string $url,
        public array $replacements = [],
        public ?string $itemId = null,
        public ?string $locationId = null,
        public ?string $loanId = null,
        public ?string $warrantyId = null,
        public ?string $taskId = null,
    ) {}

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $payload = [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'household_id' => $this->householdId,
            'alert_key' => $this->alertKey,
        ];

        if ($this->itemId !== null) {
            $payload['item_id'] = $this->itemId;
        }
        if ($this->locationId !== null) {
            $payload['location_id'] = $this->locationId;
        }
        if ($this->loanId !== null) {
            $payload['loan_id'] = $this->loanId;
        }
        if ($this->warrantyId !== null) {
            $payload['warranty_id'] = $this->warrantyId;
        }
        if ($this->taskId !== null) {
            $payload['task_id'] = $this->taskId;
        }

        return $payload;
    }
}
