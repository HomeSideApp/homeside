<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteGoogleIdentityRequest;
use App\Services\Auth\GoogleIdentityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class GoogleIdentityController extends Controller
{
    public function redirect(): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $provider = Socialite::driver('google');
        if ($provider instanceof GoogleProvider) {
            $provider->redirectUrl(route('google.link.callback'));
        }

        return $provider->redirect();
    }

    public function callback(Request $request, GoogleIdentityService $identities): RedirectResponse
    {
        try {
            $provider = Socialite::driver('google');
            if ($provider instanceof GoogleProvider) {
                $provider->redirectUrl(route('google.link.callback'));
            }
            $google = $provider->user();
            $identities->link(
                $this->authenticatedUser($request),
                (string) $google->getId(),
                (string) $google->getEmail(),
                ($google->user['email_verified'] ?? false) === true,
            );
        } catch (\Throwable $exception) {
            report($exception);

            return to_route('profile.edit')->withErrors(['google' => 'No se pudo vincular la cuenta Google.']);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cuenta Google vinculada.',
        ]);

        return to_route('profile.edit');
    }

    public function destroy(DeleteGoogleIdentityRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $user->googleIdentity()->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cuenta Google desvinculada.',
        ]);

        return to_route('profile.edit');
    }
}
