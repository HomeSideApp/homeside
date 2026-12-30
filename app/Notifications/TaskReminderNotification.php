<?php

namespace App\Notifications;

use App\Data\Tasks\TaskReminderData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Database and email reminder for a due household task occurrence.
 */
final class TaskReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly TaskReminderData $data) {}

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
        $name = (string) data_get($notifiable, 'name', '');

        return (new MailMessage)
            ->subject($this->data->title)
            ->greeting($name !== ''
                ? __('tasks.notifications.reminder.greeting', ['name' => $name])
                : __('tasks.notifications.reminder.greeting_generic'))
            ->line($this->data->message)
            ->line(__('tasks.notifications.reminder.household', ['household' => $this->data->householdName]))
            ->action(__('tasks.notifications.reminder.action'), $this->data->url)
            ->line(__('tasks.notifications.reminder.footer'));
    }
}
