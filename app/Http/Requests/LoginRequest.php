<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class LoginRequest extends FormRequest
{
    /**
     * Refuse an account that is not allowed to use the application at all.
     *
     * This is the only account-state gate that belongs to the request: it is a
     * flat refusal that leaks nothing (pending, rejected, suspended and blocked
     * all answer with the same message) and it applies to every login method.
     *
     * Whether a PROVEN password login may continue is a transport decision, not
     * a validation one: the second factor depends on the login method, so the
     * web controller decides between the OTP challenge, the enrolment bootstrap
     * and the email-verification path (see `LoginController::store()`).
     *
     * @param  User  $user  The account the presented credentials authenticated.
     */
    public function validateAuthenticatedAccount(User $user): void
    {
        if (! $user->canAccessApplication()) {
            Auth::logout();
            throw new HttpResponseException(back()->withErrors(['email' => __('app.errors.account_inactive')])->onlyInput('email'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
