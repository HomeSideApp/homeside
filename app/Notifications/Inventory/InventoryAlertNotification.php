<?php

namespace App\Notifications\Inventory;

use App\Data\Inventory\InventoryAlertData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Database and email alert for warranty, maintenance, loan and low-stock events.
 */
final class InventoryAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly InventoryAlertData $data) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->data->payload();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replacements = array_merge(
            ['household' => $this->data->householdName],
            $this->data->replacements,
        );
        $key = 'inventory.notifications.'.$this->data->type;

        return (new MailMessage)
            ->subject(__($key.'.subject', $replacements))
            ->greeting(__('notifications.common.greeting', ['name' => (string) data_get($notifiable, 'name', '')]))
            ->line(__($key.'.line', $replacements))
            ->line(__('inventory.notifications.household', $replacements))
            ->action(__('inventory.notifications.action'), $this->data->url)
            ->line(__('inventory.notifications.footer'));
    }
}
