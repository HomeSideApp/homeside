<?php

namespace Tests\Concerns;

use App\Models\HouseholdInviteLink;
use App\Notifications\InviteLinkConfirmationNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/**
 * Drives the two-step confirmation of a reusable household invite link.
 *
 * The permanent link never registers anybody from the page itself: the address
 * step mails a signed confirmation, and only that page creates the account. Any
 * test that exercises the flow end to end needs the same three moves, so they
 * live here instead of being copied into every class.
 *
 * The caller must fake notifications, exactly like the production flow mails the
 * link: the URL is read out of the notification the address step sent.
 */
trait InteractsWithInviteLinks
{
    /**
     * Run the address step and return the signed confirmation URL it mailed.
     *
     * @param  HouseholdInviteLink  $link  The invite link.
     * @param  string  $email  The address the visitor typed.
     * @return string The signed confirmation URL.
     */
    protected function requestInviteLinkConfirmation(HouseholdInviteLink $link, string $email): string
    {
        $this->post(route('invite-links.store', $link->token), ['email' => $email])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        return $this->sentInviteLinkConfirmationUrl($email);
    }

    /**
     * Read the signed URL out of the on-demand confirmation mail for an address.
     *
     * @param  string  $email  The address the mail was sent to.
     * @return string The signed confirmation URL.
     */
    protected function sentInviteLinkConfirmationUrl(string $email): string
    {
        $url = '';

        Notification::assertSentOnDemand(
            InviteLinkConfirmationNotification::class,
            function (InviteLinkConfirmationNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$url, $email): bool {
                if (($notifiable->routes['mail'] ?? null) !== $email) {
                    return false;
                }

                $url = $notification->url;

                return true;
            },
        );

        $this->assertNotSame('', $url, 'The confirmation mail carries no link.');

        return $url;
    }

    /**
     * Complete the mailed confirmation for an address.
     *
     * @param  HouseholdInviteLink  $link  The invite link.
     * @param  string  $email  The address the visitor typed.
     * @param  string  $name  The display name.
     * @param  string  $password  The chosen password.
     * @return TestResponse The confirmation response.
     */
    protected function completeInviteLinkConfirmation(
        HouseholdInviteLink $link,
        string $email,
        string $name = 'Invited Person',
        string $password = 'secret-password',
    ): TestResponse {
        return $this->post($this->requestInviteLinkConfirmation($link, $email), [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
