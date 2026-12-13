<?php

namespace App\Http\Controllers;

use App\Actions\Auth\CreateAuthenticationBootstrap;
use App\Actions\Auth\ResolveEnrolmentUrl;
use App\Actions\Auth\ResolveGoogleIdentity;
use App\Actions\Households\RegisterViaInviteLink;
use App\Data\Auth\RegistrationOutcomeData;
use App\Data\Households\RegisterViaInviteLinkData;
use App\Enums\RegistrationDecision;
use App\Http\Requests\ConfirmInviteLinkRegistrationRequest;
use App\Http\Requests\SendInviteLinkEmailRequest;
use App\Http\Requests\ViewInviteLinkConfirmationRequest;
use App\Http\Requests\ViewInviteLinkRequest;
use App\Models\HouseholdInviteLink;
use App\Models\User;
use App\Notifications\InviteLinkConfirmationNotification;
use App\Support\Auth\GoogleSecondFactorPolicy;
use App\Support\Registration\RegistrationIdentifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * The public surfaces of a reusable household invite link.
 *
 * Two branches share one link, decided by the registration contract:
 *
 *  - the PASSWORD branch asks for an address only (the page collects no
 *    password, because no session and no account may exist before the address
 *    is proven), mails a signed confirmation, and only the confirmation page
 *    collects the name and the password. The clicked mail is what proves the
 *    address, so the account is created already verified, and it still has to
 *    enrol the application's second factor;
 *  - the GOOGLE branch delegates the identity to the provider, so it joins the
 *    household and signs the person in without an application OTP.
 *
 * Invariant shared by both: no emailed link ever opens a session. The session
 * is born when the second factor is confirmed, or when Google returns.
 */
class InviteLinkController extends Controller
{
    /**
     * The single-use session marker that authorises the Google callback.
     *
     * @var string
     */
    private const GOOGLE_MARKER_KEY = 'invite-links.google.pending';

    /**
     * How long the Google marker stays usable, in minutes.
     *
     * @var int
     */
    private const GOOGLE_MARKER_TTL_MINUTES = 10;

    /**
     * How long the mailed confirmation link stays usable, in minutes.
     *
     * @var int
     */
    private const CONFIRMATION_TTL_MINUTES = 120;

    /**
     * Show the link page: an address, and the Google alternative.
     *
     * @param  ViewInviteLinkRequest  $request  The validated invite link request.
     * @param  string  $token  The public invite link token.
     * @return Response The HTTP response.
     */
    public function show(ViewInviteLinkRequest $request, string $token): Response
    {
        $link = $request->inviteLink();

        $household = $link->household()->firstOrFail();

        return Inertia::render('auth/InviteLinkEmail', [
            'token' => $link->token,
            'householdName' => $household->name,
            'storeUrl' => route('invite-links.store', $link->token),
            'googleUrl' => $this->googleUrlFor($link),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Mail a signed confirmation link for the address the visitor typed.
     *
     * This step creates no account, sends no session and consumes no use: it
     * only asks the mailbox to prove itself, which is exactly what the
     * confirmation page then relies on. An identity that already has an account
     * is answered with the generic "sign in" message and never taken over.
     *
     * @param  SendInviteLinkEmailRequest  $request  The validated address step.
     * @param  string  $token  The public invite link token.
     * @param  RegistrationIdentifier  $identifiers  The shared identity normaliser.
     * @return RedirectResponse The HTTP response.
     */
    public function store(SendInviteLinkEmailRequest $request, string $token, RegistrationIdentifier $identifiers): RedirectResponse
    {
        $link = $request->inviteLink();

        $household = $link->household()->firstOrFail();

        $email = $identifiers->normalize((string) $request->validated('email'));

        // An existing account is never taken over by an invitation, and the
        // answer never says more than "this identity exists".
        if (User::query()->where('email', $email)->exists()) {
            return back()->withErrors(['email' => __('app.errors.registration_identity_exists')]);
        }

        Notification::route('mail', $email)->notify(new InviteLinkConfirmationNotification(
            householdName: $household->name,
            url: URL::temporarySignedRoute(
                'invite-links.confirm.show',
                now()->addMinutes(self::CONFIRMATION_TTL_MINUTES),
                ['token' => $link->token, 'email' => $email],
            ),
            expiresInMinutes: self::CONFIRMATION_TTL_MINUTES,
        ));

        return back()->with('status', __('app.auth.invite_link_confirmation_sent'));
    }

    /**
     * Show the confirmation page the mailed link points at.
     *
     * The signature already proved the address, so the page shows it read-only
     * and only asks for what is still missing: a name and a password.
     *
     * @param  ViewInviteLinkConfirmationRequest  $request  The signed confirmation request.
     * @param  string  $token  The public invite link token.
     * @return Response The HTTP response.
     */
    public function showConfirmation(ViewInviteLinkConfirmationRequest $request, string $token): Response
    {
        $link = $request->inviteLink();

        $household = $link->household()->firstOrFail();

        return Inertia::render('auth/SetPassword', [
            'mode' => 'link-confirm',
            'token' => $link->token,
            'email' => $request->signedEmail(),
            'name' => '',
            'householdName' => $household->name,
            // The same signed URL, so the POST stays inside the signature.
            'storeUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Create the confirmed account and start its two-factor enrolment.
     *
     * The registration runs through the household invite-link action, so the
     * membership, the audit entry, the block check and the gate stay in one
     * place. The signed mail proved the address, hence `emailProven: true`, and
     * the account starts verified. No session is established here: it is born
     * when the enrolment is confirmed.
     *
     * @param  ConfirmInviteLinkRegistrationRequest  $request  The validated confirmation form.
     * @param  string  $token  The public invite link token.
     * @param  RegisterViaInviteLink  $action  The action responsible for the registration.
     * @param  CreateAuthenticationBootstrap  $bootstraps  The single-use bootstrap issuer.
     * @return RedirectResponse The HTTP response.
     */
    public function confirm(
        ConfirmInviteLinkRegistrationRequest $request,
        string $token,
        RegisterViaInviteLink $action,
        CreateAuthenticationBootstrap $bootstraps,
    ): RedirectResponse {
        $link = $request->inviteLink();
        $validated = $request->validated();

        $outcome = $action->execute(new RegisterViaInviteLinkData(
            token: $link->token,
            name: (string) $validated['name'],
            email: $request->signedEmail(),
            password: (string) $validated['password'],
        ), $link, 'web', emailProven: true);

        // An existing identity, a blocked identity or a denied policy never
        // joins the household and never consumes a use.
        if (! $outcome->registered() || $outcome->user === null) {
            throw ValidationException::withMessages([
                'email' => $outcome->decision === RegistrationDecision::ExistingIdentity
                    ? __('app.errors.registration_identity_exists')
                    : __('app.errors.registration_unavailable'),
            ]);
        }

        return redirect()->to($this->enrolmentUrl($outcome->user, $bootstraps));
    }

    /**
     * Start the Google branch of the link.
     *
     * The link token is the first half of the authority — it was shared by a
     * household member — and this route records that in a single-use session
     * marker before sending the visitor to Google. Google's redirect carries no
     * signature, so the marker, not the URL, is what authorises the callback.
     *
     * @param  ViewInviteLinkRequest  $request  The validated invite link request.
     * @param  string  $token  The public invite link token.
     * @return SymfonyRedirectResponse The redirect to Google.
     */
    public function googleRedirect(ViewInviteLinkRequest $request, string $token): SymfonyRedirectResponse
    {
        $link = $request->inviteLink();

        $request->session()->put(self::GOOGLE_MARKER_KEY, [
            'token' => $link->token,
            'expires_at' => now()->addMinutes(self::GOOGLE_MARKER_TTL_MINUTES)->getTimestamp(),
        ]);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Complete the Google branch: join the household and open the session.
     *
     * The identity is resolved by the shared Google use case, so the block
     * check, the Google channel policy and the approval decision keep applying
     * exactly as on the Google login screen. Google is the second factor here,
     * so a delegated installation signs the person in directly instead of
     * demanding an application OTP.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @param  string  $token  The public invite link token.
     * @param  ResolveGoogleIdentity  $identities  The shared Google identity resolver.
     * @param  RegisterViaInviteLink  $links  The household side of the invitation.
     * @param  ResolveEnrolmentUrl  $enrolment  The shared next-step decision.
     * @return RedirectResponse The HTTP response.
     */
    public function googleCallback(
        Request $request,
        string $token,
        ResolveGoogleIdentity $identities,
        RegisterViaInviteLink $links,
        ResolveEnrolmentUrl $enrolment,
    ): RedirectResponse {
        $marker = $request->session()->pull(self::GOOGLE_MARKER_KEY);

        if (! $this->googleMarkerAuthorises($marker, $token)) {
            return $this->refuseGoogle();
        }

        $link = HouseholdInviteLink::query()->where('token', $token)->first();

        // Refuse an unusable link BEFORE resolving the identity, so a link that
        // expired or was revoked meanwhile cannot create an account with no
        // household behind it.
        if (! $link instanceof HouseholdInviteLink || ! $link->isUsable()) {
            return $this->refuseGoogle();
        }

        try {
            $google = Socialite::driver('google')->user();
            // The Socialite contract does not expose the raw payload; the
            // concrete implementation does, and without it there is no
            // `email_verified` claim to trust.
            $raw = $google instanceof AbstractUser ? $google->getRaw() : [];

            $outcome = $identities->resolve(
                (string) $google->getId(),
                (string) $google->getEmail(),
                (string) $google->getName(),
                ($raw['email_verified'] ?? false) === true,
                is_string($raw['locale'] ?? null) ? $raw['locale'] : null,
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->refuseGoogle();
        }

        if ($outcome->decision === RegistrationDecision::LinkRequired) {
            return to_route('login')->withErrors(['google' => __('app.errors.google_link_required')]);
        }

        if ($outcome->decision === RegistrationDecision::Denied) {
            return $outcome->reason === 'approval_rejected'
                ? to_route('login')->with('status', __('app.auth.approval_rejected'))
                : to_route('login')->withErrors(['google' => __('app.errors.account_not_active')]);
        }

        $user = $outcome->user;

        if ($user === null) {
            return $this->refuseGoogle();
        }

        // Household side of the invitation: idempotent for a member who presses
        // the same link again, and refused when the link stopped being usable
        // while the visitor was at Google.
        if (! $links->join($link, $user)) {
            return $this->refuseGoogle();
        }

        // Approval is an axis of its own and applies to Google too: a pending
        // account is not signed in, even though it is now a member.
        if ($outcome->nextStep === RegistrationOutcomeData::NEXT_AWAIT_APPROVAL) {
            return to_route('login')->with('status', __('app.auth.registration_pending'));
        }

        // The operator may keep the application's own OTP as a hard second
        // factor; then this path ends with a forced enrolment, exactly like the
        // targeted-invitation Google flow.
        if (GoogleSecondFactorPolicy::requiresApplicationOtp()) {
            return redirect()->to($enrolment->execute($user));
        }

        // Same access gate as the Google login callback: without it, no session
        // is established.
        if (! $user->canAccessApplication()) {
            return $this->refuseGoogle();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to('/dashboard');
    }

    /**
     * Build the Google start URL for this link, or null when Google is off.
     *
     * @param  HouseholdInviteLink  $link  The invite link.
     * @return string|null The start URL, or null when Google is unavailable.
     */
    private function googleUrlFor(HouseholdInviteLink $link): ?string
    {
        if (! filled(config('services.google.client_id'))) {
            return null;
        }

        return route('invite-links.google.redirect', $link->token);
    }

    /**
     * Determine whether the session marker authorises this callback.
     *
     * The marker is only ever written by the Google start route. It must name
     * the same link as the route and still be within its ten minute lifetime.
     *
     * @param  mixed  $marker  The pulled marker, or null when there is none.
     * @param  string  $token  The link token from the route.
     * @return bool True when the marker authorises this callback.
     */
    private function googleMarkerAuthorises(mixed $marker, string $token): bool
    {
        if (! is_array($marker)) {
            return false;
        }

        $markerToken = $marker['token'] ?? null;
        $expiresAt = $marker['expires_at'] ?? null;

        if (! is_string($markerToken) || ! is_numeric($expiresAt)) {
            return false;
        }

        return hash_equals($markerToken, $token) && now()->getTimestamp() <= (int) $expiresAt;
    }

    /**
     * Refuse a Google completion without leaking the reason.
     *
     * @return RedirectResponse The redirect back to login.
     */
    private function refuseGoogle(): RedirectResponse
    {
        return to_route('login')->withErrors([
            'google' => __('app.errors.invitation_google_refused'),
        ]);
    }

    /**
     * Build the single-use enrolment URL for a freshly confirmed invitee.
     *
     * The bootstrap token is bound to the user AND the enrolment purpose, lives
     * for the enrolment lifetime (12 hours by default) and can be consumed
     * exactly once, so a link that leaks stops being a session. Issuance also
     * mails the link, so an invitee who closes the tab can still finish.
     *
     * @param  User  $user  The account that just confirmed the invitation.
     * @param  CreateAuthenticationBootstrap  $bootstraps  The bootstrap issuer.
     * @return string The redirect target.
     */
    private function enrolmentUrl(User $user, CreateAuthenticationBootstrap $bootstraps): string
    {
        if ($user->hasEnabledTwoFactorAuthentication()) {
            return route('login');
        }

        $token = $bootstraps->execute($user);

        return route('auth.bootstrap.two-factor.show', ['token' => $token]);
    }
}
