<?php

namespace Tests\Feature\Auth;

use App\Contracts\AuthenticationBootstrapRepository;
use App\Enums\ApprovalStatus;
use App\Enums\AuthenticationBootstrapPurpose;
use App\Models\AuthenticationBootstrap;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * The mailed confirmation link is the whole proof of mailbox ownership.
 *
 * Registration ends on `/login`, so the person who clicks the link has no
 * session. The link therefore authorises itself (signature over the route plus
 * the hash of the address) and the only thing it grants is a verified address
 * and, when the account still needs it, the single-use enrolment bootstrap. It
 * never signs anybody in: the session is born only when the second factor is
 * confirmed.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::create(['name' => 'Dashboard']);
        Permission::create(['name' => 'view dashboard', 'route_name' => 'dashboard', 'description' => 'Ver dashboard', 'permission_group_id' => $group->id]);
    }

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('verification.notice'))->assertOk();
    }

    public function test_the_confirmation_link_verifies_without_a_session_and_sends_the_visitor_to_enrolment(): void
    {
        $user = User::factory()->unverified()->create();
        Event::fake();

        $response = $this->get($this->signedLink($user));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/auth/bootstrap/', $location);

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);

        // The redirect target is the grant that was just issued, not a dashboard
        // the visitor could not reach. Opening it renders the enrolment page and
        // still opens no session.
        $this->get($location)->assertOk();
        $this->assertGuest();

        $this->assertSame(1, AuthenticationBootstrap::query()
            ->where('user_id', $user->id)
            ->where('purpose', AuthenticationBootstrapPurpose::TwoFactorEnrolment->value)
            ->count());
    }

    public function test_the_bootstrap_reached_from_the_link_enrols_two_factor_and_establishes_the_session(): void
    {
        $user = User::factory()->unverified()->create();
        $this->giveDashboardPermission($user);

        $location = (string) $this->get($this->signedLink($user))->headers->get('Location');
        $this->get($location)->assertOk();
        $this->assertGuest();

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

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_an_invalid_hash_returns_403_and_leaves_the_address_unverified(): void
    {
        $user = User::factory()->unverified()->create();
        Event::fake();

        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('wrong-email'),
        ]);

        $this->get($link)->assertForbidden();

        Event::assertNotDispatched(Verified::class);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
    }

    public function test_an_unknown_account_returns_403_like_a_forged_link(): void
    {
        $user = User::factory()->unverified()->create();

        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => Str::uuid()->toString(),
            'hash' => sha1($user->email),
        ]);

        $this->get($link)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_expired_signature_returns_403(): void
    {
        $user = User::factory()->unverified()->create();

        $link = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($link)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_account_with_a_second_factor_verifies_and_is_sent_to_login_without_a_session(): void
    {
        $user = User::factory()->unverified()->withTwoFactor()->create();
        Event::fake();

        $this->get($this->signedLink($user))->assertRedirect(route('login').'?verified=1');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
    }

    public function test_an_already_verified_account_is_not_verified_twice(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        Event::fake();

        $this->get($this->signedLink($user))->assertRedirect(route('login').'?verified=1');

        Event::assertNotDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();
    }

    public function test_a_pending_account_verifies_its_address_but_gets_no_enrolment_grant(): void
    {
        $user = User::factory()->unverified()->create(['approval_status' => ApprovalStatus::Pending->value]);
        Event::fake();

        $this->get($this->signedLink($user))->assertRedirect(route('login').'?verified=1');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
    }

    public function test_a_session_from_another_account_cannot_verify_the_link(): void
    {
        $user = User::factory()->unverified()->create();
        $stranger = User::factory()->withTwoFactor()->create();
        Event::fake();

        $this->actingAs($stranger)
            ->get($this->signedLink($user))
            ->assertForbidden();

        Event::assertNotDispatched(Verified::class);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertAuthenticatedAs($stranger);
    }

    public function test_the_account_own_session_can_still_use_the_link_and_is_not_signed_out(): void
    {
        $user = User::factory()->unverified()->create();
        Event::fake();

        $this->actingAs($user)->get($this->signedLink($user))->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
        $this->assertAuthenticatedAs($user);
    }

    public function test_verified_user_is_redirected_to_dashboard_from_verification_prompt(): void
    {
        $user = User::factory()->create();
        $this->giveDashboardPermission($user);

        Event::fake();

        $response = $this->actingAs($user)->get(route('verification.notice'));

        Event::assertNotDispatched(Verified::class);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_the_verification_notice_and_resend_still_require_a_session(): void
    {
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
        $this->post(route('verification.send'))->assertRedirect(route('login'));
    }

    private function giveDashboardPermission(User $user): void
    {
        $role = Role::create(['name' => 'user', 'slug' => 'user']);
        $role->syncPermissions(['view dashboard']);
        $user->assignRole($role);
    }

    /**
     * Build the confirmation link the application mails.
     */
    private function signedLink(User $user, int $lifetimeMinutes = 60): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($lifetimeMinutes),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );
    }

    /**
     * Extract the plaintext token from a bootstrap enrolment URL.
     */
    private function tokenFrom(string $url): string
    {
        $segments = array_values(array_filter(explode('/', (string) parse_url($url, PHP_URL_PATH))));

        return $segments[2] ?? '';
    }
}
