<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveEnrolmentUrl;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyEmailRequest;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    /**
     * Show the email verification page.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        if ($this->authenticatedUser($request)->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard'));
        }

        return Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        if ($user->hasVerifiedEmail()) {
            return redirect()->intended('/dashboard');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Mark the account named by the confirmation link as verified.
     *
     * This is the one place where the address can be proven WITHOUT a session,
     * because registration ends on `/login`: the link itself is the credential
     * (`VerifyEmailRequest` checks the signature, the hash and that no foreign
     * session is trying to redeem it). Nothing here signs anybody in — a
     * session is born only when the second factor is confirmed.
     *
     * Where the visitor lands depends on what is still missing:
     *
     *  - an account that may use the application and has no second factor yet
     *    gets the single-use enrolment bootstrap, so the flow that the link was
     *    mailed for can actually finish;
     *  - an account that already enrolled, or that still needs approval, is
     *    sent to log in with the usual `?verified=1` marker. Never to the
     *    dashboard: it would bounce and hide the state.
     *
     * The target account is resolved from the route, never from the session, and
     * an `id` that does not exist is refused by the request exactly like a bad
     * hash.
     *
     * @param  VerifyEmailRequest  $request  The authorised request, with the target account resolved.
     * @param  ResolveEnrolmentUrl  $enrolment  The shared next-step decision.
     * @return RedirectResponse The HTTP response.
     */
    public function verify(VerifyEmailRequest $request, ResolveEnrolmentUrl $enrolment): RedirectResponse
    {
        $user = $request->targetUser();

        abort_if($user === null, 403);

        // Idempotent on purpose: `markEmailAsVerified()` always returns true,
        // so the already-proven case is guarded explicitly and the event fires
        // exactly once per address.
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $loginUrl = route('login').'?verified=1';

        if (! $user->canAccessApplication()) {
            return redirect()->to($loginUrl);
        }

        return redirect()->to($enrolment->execute($user, $loginUrl));
    }
}
