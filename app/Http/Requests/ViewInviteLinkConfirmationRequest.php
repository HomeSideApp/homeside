<?php

namespace App\Http\Requests;

/**
 * The mailed confirmation page of a reusable household invite link.
 *
 * The permanent signature on the URL is the authority: it was mailed to the
 * address in its own payload, so reaching this page proves control of that
 * mailbox. The signature is validated here instead of in route middleware so a
 * forged or expired link answers with this flow's generic "unusable link"
 * message instead of the framework's generic 403 body.
 *
 * The address is read from the SIGNED query string only. It is what the request
 * will register; a form value can never replace it.
 */
class ViewInviteLinkConfirmationRequest extends ViewInviteLinkRequest
{
    public function authorize(): bool
    {
        abort_unless($this->hasValidSignature(), 403, __('app.errors.invite_link_unusable'));

        return parent::authorize();
    }

    /**
     * The address the mailed link proves, never one the payload claims.
     *
     * @return string The normalised signed address, or an empty string when the
     *                (genuinely signed) URL carries none.
     */
    public function signedEmail(): string
    {
        $email = $this->query('email');

        return is_string($email) ? mb_strtolower(trim($email)) : '';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
