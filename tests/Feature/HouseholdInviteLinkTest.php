<?php

namespace Tests\Feature;

use App\Contracts\AuthenticationBootstrapRepository;
use App\Enums\ApprovalStatus;
use App\Enums\AuthenticationBootstrapPurpose;
use App\Enums\HouseholdAccessProfile;
use App\Enums\InvitationPolicy;
use App\Enums\RegistrationChannel;
use App\Enums\RegistrationPolicy;
use App\Models\Contact;
use App\Models\HouseholdInviteLink;
use App\Models\HouseholdMember;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InviteLinkConfirmationNotification;
use App\Services\Auth\RegistrationSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\InteractsWithInviteLinks;
use Tests\Concerns\WithHousehold;
use Tests\TestCase;

/**
 * Verifies the reusable household invite links (create, email-first join, limits)
 * and both branches of their contract: the mailed confirmation (password) path
 * and the delegated Google path.
 *
 * The permanent link asks for an address first, mails a signed confirmation,
 * and only the confirmation page collects the name and the password: no email
 * link ever opens a session, and the mailed link is what proves the address.
 */
final class HouseholdInviteLinkTest extends TestCase
{
    use InteractsWithInviteLinks, RefreshDatabase, WithHousehold;

    private User $user;

    /**
     * Seed permissions and authenticate the household admin.
     *
     * @return void This setup method does not return a value.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Role::firstOrCreate(['slug' => 'user-invitation'], ['name' => 'User - Invitation', 'is_system' => true]);

        Notification::fake();

        $this->user = User::factory()->create();
        $this->user->assignRole('user');
        Role::where('slug', 'user')->firstOrFail()->syncPermissions(Permission::all());

        $this->createHouseholdForUser($this->user);
    }

    /**
     * Create an invite link directly with the given limits.
     *
     * @param  array<string, mixed>  $attributes  The link attributes
     * @return HouseholdInviteLink The persisted link
     */
    private function makeLink(array $attributes = []): HouseholdInviteLink
    {
        return HouseholdInviteLink::create(array_merge([
            'household_id' => $this->household->id,
            'created_by' => $this->user->id,
            'token' => 'token-'.str()->random(40),
        ], $attributes));
    }

    /**
     * Build a signed confirmation URL by hand, as the mail would.
     *
     * @param  HouseholdInviteLink  $link  The invite link.
     * @param  string  $email  The address the link is bound to.
     * @return string The signed confirmation URL.
     */
    private function signedConfirmationUrl(HouseholdInviteLink $link, string $email): string
    {
        return URL::temporarySignedRoute(
            'invite-links.confirm.show',
            now()->addHour(),
            ['token' => $link->token, 'email' => $email],
        );
    }

    /**
     * Extract the plaintext token from a bootstrap enrolment URL.
     *
     * @param  string  $url  The `/auth/bootstrap/{token}/2fa` URL.
     * @return string The plaintext token.
     */
    private function tokenFrom(string $url): string
    {
        $segments = array_values(array_filter(explode('/', (string) parse_url($url, PHP_URL_PATH))));

        return $segments[2] ?? '';
    }

    /**
     * Fake the Google driver with the identity Google would report.
     *
     * @param  string  $sub  The Google subject identifier.
     * @param  string  $email  The address Google reports.
     * @param  bool  $verified  Whether Google reports the address as verified.
     */
    private function fakeGoogle(string $sub, string $email, bool $verified = true): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => $sub,
            'email' => $email,
            'email_verified' => $verified,
        ]));
    }

    /**
     * Confirm that an admin can create an unlimited invite link and open its page.
     *
     * @return void This test method does not return a value.
     */
    public function test_admin_can_create_an_invite_link_and_open_its_email_page(): void
    {
        config(['services.google.client_id' => null]);

        $this->actingAs($this->user)
            ->post(route('households.invite-links.store', $this->household), [])
            ->assertSessionHasNoErrors();

        $link = HouseholdInviteLink::firstOrFail();
        $this->assertNull($link->expires_at);
        $this->assertNull($link->max_uses);
        $this->assertSame(0, $link->uses_count);

        // The link page collects the address only: the name and the password
        // are asked for on the confirmation page the mail carries.
        $this->get(route('invite-links.show', $link->token))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('auth/InviteLinkEmail')
                ->where('token', $link->token)
                ->where('householdName', $this->household->name)
                ->where('storeUrl', route('invite-links.store', $link->token))
                ->where('googleUrl', null));
    }

    /**
     * Confirm that the link page offers its own Google start route when configured.
     *
     * @return void This test method does not return a value.
     */
    public function test_the_link_page_offers_google_when_it_is_configured(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        $link = $this->makeLink();

        $this->get(route('invite-links.show', $link->token))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('auth/InviteLinkEmail')
                ->where('googleUrl', route('invite-links.google.redirect', $link->token)));
    }

    /**
     * Confirm that asking for the confirmation link creates no user and mails one link.
     *
     * @return void This test method does not return a value.
     */
    public function test_asking_for_the_confirmation_link_creates_no_user_and_mails_the_link(): void
    {
        $link = $this->makeLink();

        $this->post(route('invite-links.store', $link->token), ['email' => 'nueva@example.com'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // The address step never creates the account, never consumes a use and
        // never opens a session.
        $this->assertDatabaseMissing('users', ['email' => 'nueva@example.com']);
        $this->assertSame(0, $link->fresh()->uses_count);
        $this->assertGuest();

        Notification::assertSentOnDemandOnce(InviteLinkConfirmationNotification::class);

        $url = $this->sentInviteLinkConfirmationUrl('nueva@example.com');

        $this->assertStringContainsString('/invite/'.$link->token.'/confirm', $url);
        $this->assertStringContainsString('signature=', $url);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('nueva@example.com', $query['email'] ?? null);
    }

    /**
     * Confirm that the mailed link is refused when its signature is forged.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_forged_confirmation_link_is_refused(): void
    {
        $link = $this->makeLink();

        $this->get(route('invite-links.confirm.show', ['token' => $link->token, 'email' => 'forged@example.com']))
            ->assertForbidden();

        $this->post(
            route('invite-links.confirm.show', ['token' => $link->token, 'email' => 'forged@example.com']),
            [
                'name' => 'Forged',
                'email' => 'forged@example.com',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
            ],
        )->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'forged@example.com']);
        $this->assertSame(0, $link->fresh()->uses_count);
    }

    /**
     * Confirm that an expired confirmation link is refused.
     *
     * @return void This test method does not return a value.
     */
    public function test_an_expired_confirmation_link_is_refused(): void
    {
        $link = $this->makeLink();

        $url = URL::temporarySignedRoute(
            'invite-links.confirm.show',
            now()->subMinute(),
            ['token' => $link->token, 'email' => 'expired@example.com'],
        );

        $this->get($url)->assertForbidden();

        $this->post($url, [
            'name' => 'Expired',
            'email' => 'expired@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'expired@example.com']);
        $this->assertSame(0, $link->fresh()->uses_count);
    }

    /**
     * Confirm that the signature binds the link token and the address it proves.
     *
     * @return void This test method does not return a value.
     */
    public function test_the_confirmation_link_binds_the_token_and_the_address(): void
    {
        $link = $this->makeLink();
        $other = $this->makeLink();

        $url = $this->signedConfirmationUrl($link, 'bound@example.com');

        // Swapping the token in the path invalidates the signature: the mailed
        // link can never be replayed against another household's link.
        $tampered = str_replace('/invite/'.$link->token.'/', '/invite/'.$other->token.'/', $url);
        $this->get($tampered)->assertForbidden();

        // The address the form posts must be the address the link proved.
        $this->post($url, [
            'name' => 'Bound',
            'email' => 'other@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'other@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'bound@example.com']);
        $this->assertSame(0, $other->fresh()->uses_count);
    }

    /**
     * Confirm the happy path: the confirmation page creates a verified member and
     * hands out a single-use enrolment bootstrap without opening a session.
     *
     * @return void This test method does not return a value.
     */
    public function test_confirming_the_link_creates_a_verified_member_and_starts_the_enrolment(): void
    {
        $link = $this->makeLink(['access_profile' => HouseholdAccessProfile::Reader]);
        $url = $this->requestInviteLinkConfirmation($link, 'rafael@example.com');

        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('auth/SetPassword')
                ->where('mode', 'link-confirm')
                ->where('token', $link->token)
                ->where('email', 'rafael@example.com')
                ->where('householdName', $this->household->name)
                ->where('storeUrl', $url));

        $response = $this->post($url, [
            'name' => 'Rafael Ortega',
            'email' => 'rafael@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/auth/bootstrap/', $location);
        $this->assertStringContainsString('/2fa', $location);

        $user = User::where('email', 'rafael@example.com')->firstOrFail();
        $this->assertSame('Rafael Ortega', $user->name);
        // The mailed confirmation proved the address: the account is created
        // verified instead of starting unverified.
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->can_create_households_override);

        $this->assertDatabaseHas('household_members', [
            'household_id' => $this->household->id,
            'user_id' => $user->id,
            'access_profile' => HouseholdAccessProfile::Reader->value,
        ]);
        $this->assertSame(1, $link->fresh()->uses_count);

        // The link creator's address book gets the new member as contact
        $this->assertDatabaseHas('contact_emails', ['value' => 'rafael@example.com']);
        $contact = Contact::where('user_id', $this->user->id)->first();
        $this->assertNotNull($contact);

        // Opening the enrolment page is not authentication either.
        $this->assertGuest();
        $this->get($location)->assertOk();
        $this->assertGuest();
    }

    /**
     * Confirm that completing the enrolment after the confirmation opens the session.
     *
     * @return void This test method does not return a value.
     */
    public function test_completing_the_enrolment_after_the_confirmation_opens_the_session(): void
    {
        $link = $this->makeLink();

        $response = $this->completeInviteLinkConfirmation($link, 'enrol@example.com');
        $location = (string) $response->headers->get('Location');

        $token = $this->tokenFrom($location);
        $bootstrap = app(AuthenticationBootstrapRepository::class)
            ->findActive($token, AuthenticationBootstrapPurpose::TwoFactorEnrolment);
        $this->assertNotNull($bootstrap);

        $secret = (new Google2FA)->generateSecretKey();

        $this->withSession(['auth_bootstrap_secret_'.$bootstrap->id => $secret])
            ->post(route('auth.bootstrap.two-factor.confirm', ['token' => $token]), [
                'code' => (new Google2FA)->getCurrentOtp($secret),
            ])
            ->assertOk();

        $user = User::where('email', 'enrol@example.com')->firstOrFail();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    /**
     * Confirm that an address that already has an account is never taken over.
     *
     * @return void This test method does not return a value.
     */
    public function test_an_existing_account_gets_the_generic_message_and_no_mail(): void
    {
        $original = User::factory()->create([
            'email' => 'taken@example.com',
            'password' => 'original-password',
        ]);
        $originalHash = $original->password;
        $originalName = $original->name;
        $link = $this->makeLink();

        $this->post(route('invite-links.store', $link->token), ['email' => 'taken@example.com'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();

        $existing = User::query()->where('email', 'taken@example.com')->firstOrFail();
        $this->assertSame($originalHash, $existing->password);
        $this->assertSame($originalName, $existing->name);
        $this->assertSame(1, User::query()->where('email', 'taken@example.com')->count());
        $this->assertSame(0, $link->fresh()->uses_count);
    }

    /**
     * Confirm that the settings page exposes the household invite links.
     *
     * @return void This test method does not return a value.
     */
    public function test_settings_page_exposes_invite_links(): void
    {
        $link = $this->makeLink(['max_uses' => 5]);

        $this->actingAs($this->user)
            ->get(route('households.settings.edit', $this->household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('households/settings/Edit')
                ->has('invite_links', 1)
                ->where('invite_links.0.id', $link->id)
                ->where('invite_links.0.max_uses', 5));
    }

    /**
     * Confirm that a link stops accepting confirmations once max_uses is reached.
     *
     * @return void This test method does not return a value.
     */
    public function test_registration_is_rejected_when_max_uses_is_reached(): void
    {
        $link = $this->makeLink(['max_uses' => 1, 'uses_count' => 1]);

        // The link is already exhausted, so even the address step is refused
        // and no mail is ever sent for it.
        $this->post(route('invite-links.store', $link->token), ['email' => 'otro@example.com'])
            ->assertNotFound();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'otro@example.com']);
    }

    /**
     * Confirm that a link exhausted between the mail and the confirmation creates nobody.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_link_exhausted_after_the_mail_creates_no_user(): void
    {
        $link = $this->makeLink(['max_uses' => 1]);
        $url = $this->signedConfirmationUrl($link, 'late@example.com');

        $link->update(['uses_count' => 1]);

        $this->get($url)->assertNotFound();

        $this->post($url, [
            'name' => 'Late',
            'email' => 'late@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'late@example.com']);
        $this->assertSame(0, HouseholdMember::query()->where('household_id', $this->household->id)->where('user_id', '!=', $this->user->id)->count());
    }

    /**
     * Confirm that an expired link stops accepting registrations.
     *
     * @return void This test method does not return a value.
     */
    public function test_registration_is_rejected_when_the_link_expired(): void
    {
        $link = $this->makeLink(['expires_at' => now()->subDay()]);

        $this->post(route('invite-links.store', $link->token), ['email' => 'caducado@example.com'])
            ->assertNotFound();

        $this->get(route('invite-links.show', $link->token))->assertNotFound();
        $this->get($this->signedConfirmationUrl($link, 'caducado@example.com'))->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'caducado@example.com']);
    }

    /**
     * Confirm that revoking a link blocks both the page and new registrations.
     *
     * @return void This test method does not return a value.
     */
    public function test_revoked_link_blocks_registrations(): void
    {
        $link = $this->makeLink();

        $this->actingAs($this->user)
            ->delete(route('households.invite-links.destroy', [$this->household, $link]))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($link->fresh()->revoked_at);

        $this->get(route('invite-links.show', $link->token))->assertNotFound();

        $this->post(route('invite-links.store', $link->token), ['email' => 'revocado@example.com'])
            ->assertNotFound();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'revocado@example.com']);
    }

    /**
     * Confirm that a disabled invitation channel answers 404 on every route.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_disabled_invitation_channel_answers_not_found(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        $link = $this->makeLink();

        app(RegistrationSettings::class)->setInvitationPolicy(
            RegistrationChannel::HouseholdInvitation,
            InvitationPolicy::Disabled,
        );

        $this->get(route('invite-links.show', $link->token))->assertNotFound();
        $this->post(route('invite-links.store', $link->token), ['email' => 'off@example.com'])->assertNotFound();
        $this->get($this->signedConfirmationUrl($link, 'off@example.com'))->assertNotFound();
        $this->get(route('invite-links.google.redirect', $link->token))->assertNotFound();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'off@example.com']);
    }

    /**
     * Confirm that a Google sign-in through the link joins the household and enters directly.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_google_sign_in_from_the_link_joins_the_household_and_opens_the_session(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        app(RegistrationSettings::class)->setPolicy(RegistrationChannel::Google, RegistrationPolicy::Open);

        $link = $this->makeLink(['access_profile' => HouseholdAccessProfile::Buyer]);
        $this->fakeGoogle('google-link-sub', 'google-link@example.com');

        $this->get(route('invite-links.google.redirect', $link->token))
            ->assertRedirect('https://socialite.fake/google/authorize');

        $this->get(route('invite-links.google.callback', $link->token))
            ->assertRedirect('/dashboard');

        $user = User::where('email', 'google-link@example.com')->firstOrFail();

        // Google is the second factor: the account is verified by the provider
        // and no application OTP is demanded or enrolled.
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('household_members', [
            'household_id' => $this->household->id,
            'user_id' => $user->id,
            'access_profile' => HouseholdAccessProfile::Buyer->value,
        ]);
        $this->assertDatabaseHas('google_identities', [
            'user_id' => $user->id,
            'google_sub' => 'google-link-sub',
        ]);
        $this->assertSame(1, $link->fresh()->uses_count);
        $this->assertNull(session('invite-links.google.pending'));
    }

    /**
     * Confirm that a second Google pass through the same link is idempotent.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_second_google_sign_in_does_not_duplicate_the_membership(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        app(RegistrationSettings::class)->setPolicy(RegistrationChannel::Google, RegistrationPolicy::Open);

        $link = $this->makeLink();
        $this->fakeGoogle('google-twice-sub', 'google-twice@example.com');

        $this->get(route('invite-links.google.redirect', $link->token))->assertRedirect();
        $this->get(route('invite-links.google.callback', $link->token))->assertRedirect('/dashboard');

        $user = User::where('email', 'google-twice@example.com')->firstOrFail();

        // A second pass means a second browser session: the first one is
        // signed in, and the Google routes are guest-only.
        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();

        $this->get(route('invite-links.google.redirect', $link->token))
            ->assertRedirect('https://socialite.fake/google/authorize');
        $this->get(route('invite-links.google.callback', $link->token))->assertRedirect('/dashboard');

        $this->assertSame(1, User::query()->where('email', 'google-twice@example.com')->count());
        $this->assertSame(1, HouseholdMember::query()
            ->where('household_id', $this->household->id)
            ->where('user_id', $user->id)
            ->count());
        $this->assertSame(1, $link->fresh()->uses_count);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Confirm that Google registration still waits for approval when the policy says so.
     *
     * @return void This test method does not return a value.
     */
    public function test_a_google_sign_in_that_requires_approval_waits_without_a_session(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        $this->fakeGoogle('google-pending-sub', 'google-pending@example.com');

        $link = $this->makeLink();

        $this->get(route('invite-links.google.redirect', $link->token))->assertRedirect();

        // The self-hosted default for the Google channel is approval_required,
        // so the invitation cannot skip the administrator's decision.
        $this->get(route('invite-links.google.callback', $link->token))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('app.auth.registration_pending'));

        $this->assertGuest();

        $user = User::where('email', 'google-pending@example.com')->firstOrFail();
        $this->assertSame(ApprovalStatus::Pending->value, $user->approval_status);
        $this->assertDatabaseHas('household_members', [
            'household_id' => $this->household->id,
            'user_id' => $user->id,
        ]);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    /**
     * Confirm that the Google callback needs the single-use session marker.
     *
     * @return void This test method does not return a value.
     */
    public function test_the_google_callback_without_the_session_marker_is_refused(): void
    {
        $link = $this->makeLink();
        $this->fakeGoogle('google-no-marker-sub', 'google-no-marker@example.com');

        $this->get(route('invite-links.google.callback', $link->token))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'google-no-marker@example.com']);
        $this->assertSame(0, $link->fresh()->uses_count);
    }

    /**
     * Confirm the API lifecycle: create, public registration and reuse rejection.
     *
     * @return void This test method does not return a value.
     */
    public function test_api_invite_link_lifecycle(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('api.v1.households.invite-links.store', $this->household), [
                'max_uses' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.max_uses', 1);

        $link = HouseholdInviteLink::firstOrFail();

        $this->getJson(route('api.v1.invite-links.show', $link->token))
            ->assertOk()
            ->assertJsonPath('data.id', $link->id);

        $this->postJson(route('api.v1.invite-links.store', $link->token), [
            'token' => $link->token,
            'name' => 'API User',
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'api-user@example.com')
            ->assertJsonPath('data.household.id', $this->household->id);

        $this->postJson(route('api.v1.invite-links.store', $link->token), [
            'token' => $link->token,
            'email' => 'second@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertStatus(422);

        $this->actingAs($this->user)
            ->deleteJson(route('api.v1.households.invite-links.destroy', [$this->household, $link]))
            ->assertNoContent();

        $this->assertNotNull($link->fresh()->revoked_at);
    }
}
