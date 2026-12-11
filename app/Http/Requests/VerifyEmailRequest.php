<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorise the mailed address-confirmation link.
 *
 * The link is the only credential: the person who clicks it was just
 * registered and has no session, so the target account comes from the route,
 * never from the session. The signature (`signed` middleware) already rejected
 * a forged or expired URL before this runs; the hash proves the address the
 * signature was issued for.
 *
 * A session is NOT required, but it is not ignored either: when the visitor is
 * signed in as somebody else, the link is refused. Otherwise a signed-in
 * account could redeem another account's link and the address proof would stop
 * belonging to the mailbox that received it.
 *
 * An unknown id answers exactly like a wrong hash — a plain 403 — so the
 * endpoint never becomes an oracle for "this account exists".
 */
class VerifyEmailRequest extends FormRequest
{
    /** @var User|null|false The resolved target account, false until resolved. */
    private User|null|false $target = false;

    public function authorize(): bool
    {
        $user = $this->targetUser();

        if ($user === null) {
            return false;
        }

        $sessionUser = $this->user();

        if ($sessionUser instanceof User && ! $sessionUser->is($user)) {
            return false;
        }

        return hash_equals((string) $this->route('id'), (string) $user->getKey())
            && hash_equals((string) $this->route('hash'), sha1($user->getEmailForVerification()));
    }

    /**
     * Resolve the account the link belongs to, from the route.
     *
     * @return User|null The account named by `{id}`, or null when it does not exist.
     */
    public function targetUser(): ?User
    {
        if ($this->target === false) {
            $id = $this->route('id');

            $this->target = is_scalar($id) ? User::query()->find($id) : null;
        }

        return $this->target;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
