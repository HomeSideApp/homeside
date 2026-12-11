<?php

namespace App\Http\Requests;

use Illuminate\Validation\ValidationException;

/**
 * The confirmation form of a reusable household invite link: name and password.
 *
 * Everything that authorises the registration (the mailed signature, the link's
 * validity, the installation's invitation policy) comes from the parent request.
 * This class only validates the values the person types, and refuses a form
 * that carries an address other than the one the link proved.
 */
class ConfirmInviteLinkRegistrationRequest extends ViewInviteLinkConfirmationRequest
{
    protected function passedValidation(): void
    {
        $posted = mb_strtolower(trim((string) $this->input('email')));

        if (! hash_equals($this->signedEmail(), $posted)) {
            throw ValidationException::withMessages([
                'email' => __('app.errors.invite_link_unusable'),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
