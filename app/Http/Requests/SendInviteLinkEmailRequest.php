<?php

namespace App\Http\Requests;

/**
 * The address step of a reusable household invite link.
 *
 * It asks for nothing but the email: the name and the password are collected on
 * the confirmation page the mail carries, because that page is the only place
 * where possession of the address has been proven.
 *
 * The link's own validity (revoked, expired, exhausted) and the installation's
 * invitation policy are enforced by the parent request and by the route
 * middleware, so the publisher cannot drift from the rest of the flow.
 */
class SendInviteLinkEmailRequest extends ViewInviteLinkRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
