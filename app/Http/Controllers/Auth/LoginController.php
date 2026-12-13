<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveEnrolmentUrl;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles web authentication.
 *
 * The second factor depends on the LOGIN METHOD, never on the account: Google
 * signs in without the application OTP (the provider is the second factor),
 * while a password is only the first factor and always demands the OTP.
 */
class LoginController extends Controller
{
    /**
     * Show the login page.
     *
     * @return Response The HTTP response.
     */
    public function show(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     *
     * The password is never enough on its own, so nothing below this point
     * opens a session. Four outcomes, in a fixed and fail-closed order:
     *
     *  1. an account that may not use the application is refused by the form
     *     request with its existing message;
     *  2. a password login without a second factor is sent to the enrolment
     *     bootstrap (or to email verification first), because refusing it was
     *     a dead end for the account that adopted a password after signing up
     *     with Google;
     *  3. a password login with a second factor goes to the OTP challenge, as
     *     it always did;
     *  4. wrong credentials are just wrong credentials.
     *
     * @param  LoginRequest  $request  The incoming HTTP request.
     * @param  ResolveEnrolmentUrl  $enrolment  The shared enrolment decision.
     * @return RedirectResponse The HTTP response.
     */
    public function store(LoginRequest $request, ResolveEnrolmentUrl $enrolment): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => __('auth.failed'),
            ])->onlyInput('email');
        }

        $user = $this->authenticatedUser($request);

        $request->validateAuthenticatedAccount($user);

        // The password is only the first factor: drop the session `attempt()`
        // just created before handing out any next step.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return $this->withoutSecondFactor($user, $enrolment);
        }

        // Redirigir al desafío OTP
        $request->session()->put('login.id', $user->id);

        return redirect()->route('two-factor.login');
    }

    /**
     * Resolve the next step for a proven password login that has no OTP yet.
     *
     * The account may use the application at this point (the form request
     * already refused every blocked, suspended, rejected or pending one), so
     * the only remaining question is whether its address is proven:
     *
     *  - an unproven address takes the verification path, because the
     *    verification link is what hands out an enrolment bootstrap afterwards;
     *  - a proven address gets a fresh `TwoFactorEnrolment` bootstrap and is
     *    sent to the enrolment page, with the flash explaining why. The
     *    bootstrap — not a session — is the credential here, and it is also
     *    mailed, so closing the tab is not the end of the road.
     *
     * @param  User  $user  The account whose password was just proven.
     * @param  ResolveEnrolmentUrl  $enrolment  The shared enrolment decision.
     * @return RedirectResponse The HTTP response.
     */
    private function withoutSecondFactor(User $user, ResolveEnrolmentUrl $enrolment): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();

            return to_route('login')
                ->with('status', __('app.auth.verify_email_to_continue'))
                ->onlyInput('email');
        }

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('app.auth.two_factor_enrolment_required'),
        ]);

        return redirect()->to($enrolment->execute($user));
    }

    /**
     * Destroy an authenticated session.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return RedirectResponse The HTTP response.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
