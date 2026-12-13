<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The signed confirmation link of a reusable household invite link.
 *
 * It is sent on demand to the address a visitor typed on the permanent link
 * page, because that address has no account yet: the mail IS the proof that the
 * person controls the mailbox. The link carries the invite token and the
 * address inside a temporary signature, so it cannot be edited into a
 * confirmation for another household or another address, and it stops working
 * when it expires.
 *
 * The URL is a public constructor argument on purpose: the transport decides
 * nothing about it, and the test suite asserts the exact link that was mailed.
 */
final class InviteLinkConfirmationNotification extends Notification
{
    /**
     * @param  string  $householdName  The household the link belongs to.
     * @param  string  $url  The signed confirmation URL.
     * @param  int  $expiresInMinutes  How long the link stays usable, in minutes.
     */
    public function __construct(
        public string $householdName,
        public string $url,
        public int $expiresInMinutes,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.invite_link_confirmation.subject', ['app' => config('app.name')]))
            ->greeting(__('notifications.common.generic_greeting'))
            ->line(__('notifications.invite_link_confirmation.line', [
                'household' => $this->householdName,
                'app' => config('app.name'),
            ]))
            ->line(__('notifications.invite_link_confirmation.instructions'))
            ->action(__('notifications.invite_link_confirmation.action'), $this->url)
            ->line(__('notifications.invite_link_confirmation.expires', ['minutes' => $this->expiresInMinutes]))
            ->line(__('notifications.common.not_requested'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'household_name' => $this->householdName,
            'expires_in_minutes' => $this->expiresInMinutes,
        ];
    }
}
