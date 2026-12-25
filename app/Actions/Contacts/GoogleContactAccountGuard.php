<?php

namespace App\Actions\Contacts;

use App\Models\ContactSource;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Shared validation for connecting or reconnecting a Google Contacts source.
 * Used by the web callback request and the mobile OAuth handshake.
 */
final class GoogleContactAccountGuard
{
    public function validateIdentity(SocialiteUser $google): void
    {
        abort_unless((string) $google->getId() !== ''
            && (string) $google->getEmail() !== ''
            && ($google->user['email_verified'] ?? false) === true, 422);
    }

    public function validateRefreshToken(?string $refreshToken): void
    {
        abort_unless(is_string($refreshToken) && trim($refreshToken) !== '', 422);
    }

    public function authorizeNewConnection(User $user, string $sub): void
    {
        Gate::forUser($user)->authorize('create', ContactSource::class);

        if (ContactSource::query()->where('provider', 'google')->where('user_id', $user->id)
            ->where('provider_configuration->google_sub', $sub)->exists()) {
            throw ValidationException::withMessages(['google' => __('app.errors.google_account_already_connected')]);
        }
    }

    public function authorizeReconnection(User $user, ContactSource $source, string $sub): void
    {
        Gate::forUser($user)->authorize('update', $source);

        abort_unless($source->provider === 'google'
            && $source->user_id === $user->id
            && ($source->provider_configuration['google_sub'] ?? null) === $sub, 403);
    }
}
