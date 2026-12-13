<?php

namespace Tests\Feature\Auth;

use App\Contracts\AuthenticationBootstrapRepository;
use App\Enums\AuthenticationBootstrapPurpose;
use App\Enums\RegistrationChannel;
use App\Enums\RegistrationPolicy;
use App\Models\AuthenticationBootstrap;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Services\Auth\RegistrationSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * The second factor depends on the LOGIN METHOD, not on the account.
 *
 * Entering with Google never asks for the application OTP (the provider is the
 * second factor). Entering with a password always does. The case that used to
 * dead-end is the account created through Google that later adopts a password
 * through "forgot password": it has no OTP to present, so a password login must
 * hand it an enrolment bootstrap instead of refusing it.
 *
 * The refusal is kept for what it was really protecting: an account that cannot
 * use the application (pending, suspended, blocked, rejected) never gets an
 * enrolment path, and an unproven address must be verified first.
 */
class PasswordLoginWithoutSecondFactorTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password123';

    public function test_a_password_login_without_a_second_factor_is_sent_to_enrolment_and_never_signs_in(): void
    {
        Notification::fake();

        $user = User::factory()->create(['password' => Hash::make(self::PASSWORD)]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $location = (string) $response->headers->get('Location');

        $response->assertRedirect();
        $this->assertStringContainsString('auth/bootstrap', $location);
        $this->assertGuest();

        $this->assertSame(1, AuthenticationBootstrap::query()
            ->where('user_id', $user->id)
            ->where('purpose', AuthenticationBootstrapPurpose::TwoFactorEnrolment->value)
            ->count());

        // Opening the enrolment page is not authentication either, and the
        // message explaining why the person is there arrives with it.
        $this->get($location)->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('auth/OtpSetup')
            ->hasFlash('toast.message', __('app.auth.two_factor_enrolment_required'))
        );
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

    public function test_a_password_login_without_a_second_factor_and_an_unverified_email_takes_the_verification_path(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create(['password' => Hash::make(self::PASSWORD)]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', __('app.auth.verify_email_to_continue'));

        // The address is proven first; the verification link is what hands out
        // the enrolment bootstrap afterwards.
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
        $this->assertGuest();
    }

    public function test_a_pending_account_without_a_second_factor_keeps_the_existing_refusal(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make(self::PASSWORD),
            'approval_status' => 'pending',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('app.errors.account_inactive')]);

        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
        Notification::assertNothingSent();
        $this->assertGuest();
    }

    public function test_a_suspended_or_blocked_account_without_a_second_factor_keeps_the_existing_refusal(): void
    {
        Notification::fake();

        $users = [
            User::factory()->suspended()->create(['password' => Hash::make(self::PASSWORD)]),
            User::factory()->blocked()->create(['password' => Hash::make(self::PASSWORD)]),
        ];

        foreach ($users as $user) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email,
                'password' => self::PASSWORD,
            ])->assertRedirect(route('login'))
                ->assertSessionHasErrors(['email' => __('app.errors.account_inactive')]);

            $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
        }

        Notification::assertNothingSent();
        $this->assertGuest();
    }

    public function test_a_password_login_with_an_enrolled_second_factor_still_reaches_the_challenge(): void
    {
        Notification::fake();

        $user = User::factory()->withTwoFactor()->create(['password' => Hash::make(self::PASSWORD)]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);

        $this->assertGuest();
        $this->assertSame(0, AuthenticationBootstrap::query()->where('user_id', $user->id)->count());
        Notification::assertNothingSent();
    }

    /**
     * The story the contract closes: an account created through Google has no
     * second factor, adopts a password through "forgot password" and must be
     * able to enter with it after enrolling the OTP — not be told to call an
     * administrator.
     */
    public function test_a_google_created_account_that_sets_a_password_enrols_the_second_factor_and_enters(): void
    {
        Notification::fake();

        config([
            'registration.block.key' => 'password-login-enrolment-key',
            'registration.block.key_id' => 'v1',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);
        app(RegistrationSettings::class)->setPolicy(RegistrationChannel::Google, RegistrationPolicy::Open);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-password-sub',
            'email' => 'google-password@example.com',
            'email_verified' => true,
        ]));

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'google-password@example.com')->firstOrFail();

        // Google was the second factor for that entry, so the account carries
        // no OTP — and its random password is not known by anybody.
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasEnabledTwoFactorAuthentication());

        $this->post(route('logout'));

        // "Forgot password" is how a Google-created account adopts a password.
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $this->post(URL::temporarySignedRoute('password.update', now()->addMinutes(30), ['user' => $user->id]), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'new-password-123',
        ]);

        $location = (string) $response->headers->get('Location');

        $response->assertRedirect();
        $this->assertStringContainsString('auth/bootstrap', $location);
        $this->assertGuest();

        $bootstrap = AuthenticationBootstrap::query()
            ->where('user_id', $user->id)
            ->where('purpose', AuthenticationBootstrapPurpose::TwoFactorEnrolment->value)
            ->sole();

        $this->get($location)->assertOk();
        $this->assertGuest();

        $secret = (new Google2FA)->generateSecretKey();

        $this->withSession(['auth_bootstrap_secret_'.$bootstrap->id => $secret])
            ->post(route('auth.bootstrap.two-factor.confirm', ['token' => $this->tokenFrom($location)]), [
                'code' => (new Google2FA)->getCurrentOtp($secret),
            ])
            ->assertOk();

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertAuthenticatedAs($user);

        // And from now on the same password login presents the OTP challenge.
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'new-password-123',
        ])->assertRedirect(route('two-factor.login'));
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
}
