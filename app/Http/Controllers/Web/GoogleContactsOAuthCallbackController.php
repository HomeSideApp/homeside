<?php

namespace App\Http\Controllers\Web;

use App\Actions\Contacts\ConnectGoogleContactSource;
use App\Actions\Contacts\GoogleContactAccountGuard;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Stateless Google OAuth callback for the mobile Contacts flow.
 *
 * The mobile app starts the handshake through the API (which stores a one-time
 * signed state bound to the user), opens Google in a Custom Tab and comes back
 * here without a web session. On success the source is created through the same
 * action the web flow uses, and the app is resumed through the deep link scheme
 * with a one-time handoff token (never Google tokens in the URL).
 */
final class GoogleContactsOAuthCallbackController extends Controller
{
    public function callback(Request $request): RedirectResponse
    {
        $scheme = (string) config('services.google.mobile_deeplink_scheme', 'homeshop');
        $error = static fn (string $code): RedirectResponse => redirect($scheme.'://oauth/google?status=error&code='.$code);

        $state = (string) $request->query('state', '');
        $entry = $state !== '' ? Cache::pull('google-contact-state:'.hash('sha256', $state)) : null;

        if (! is_array($entry) || ! is_string($entry['user_id'] ?? null)) {
            return $error('state');
        }

        if ($request->query('error') !== null) {
            return $error('denied');
        }

        $user = User::query()->find($entry['user_id']);

        if ($user === null) {
            return $error('user');
        }

        try {
            /** @var AbstractProvider $driver */
            $driver = Socialite::driver('google');
            $google = $driver
                ->stateless()
                ->redirectUrl(route('contacts.google.oauth.callback'))
                ->user();

            if (! $google instanceof SocialiteUser) {
                throw new \RuntimeException('Unexpected Google OAuth user.');
            }

            $guard = app(GoogleContactAccountGuard::class);
            $guard->validateIdentity($google);
            $guard->validateRefreshToken($google->refreshToken);
            $sub = (string) $google->getId();
            $guard->authorizeNewConnection($user, $sub);

            $source = app(ConnectGoogleContactSource::class)->execute(
                $user,
                [
                    'sub' => $sub,
                    'email' => (string) $google->getEmail(),
                    'access_token' => (string) $google->token,
                    'refresh_token' => (string) $google->refreshToken,
                    'expires_in' => max(60, (int) $google->expiresIn),
                ],
                (string) $google->getEmail(),
                (string) __('app.contacts.default_favorite_label'),
            );
        } catch (\Throwable $exception) {
            report($exception);

            return $error('google');
        }

        $handoff = Str::random(64);
        Cache::put(
            'google-contact-handoff:'.hash('sha256', $handoff),
            ['user_id' => $user->id, 'source_id' => $source->id],
            now()->addMinutes(10),
        );

        return redirect($scheme.'://oauth/google?status=ok&handoff='.$handoff);
    }
}
