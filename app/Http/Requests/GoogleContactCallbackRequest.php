<?php

namespace App\Http\Requests;

use App\Actions\Contacts\GoogleContactAccountGuard;
use App\Models\ContactSource;
use Illuminate\Foundation\Http\FormRequest;
use Laravel\Socialite\Two\User;

class GoogleContactCallbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    public function validateIdentity(User $google): void
    {
        app(GoogleContactAccountGuard::class)->validateIdentity($google);
    }

    public function authorizeReconnection(ContactSource $source, string $sub): void
    {
        $user = $this->user();
        abort_if(! $user instanceof \App\Models\User, 403);
        app(GoogleContactAccountGuard::class)->authorizeReconnection($user, $source, $sub);
    }

    public function validateRefreshToken(?string $refreshToken): void
    {
        app(GoogleContactAccountGuard::class)->validateRefreshToken($refreshToken);
    }

    public function authorizeNewConnection(string $sub): void
    {
        $user = $this->user();
        abort_if(! $user instanceof \App\Models\User, 403);
        app(GoogleContactAccountGuard::class)->authorizeNewConnection($user, $sub);
    }
}
