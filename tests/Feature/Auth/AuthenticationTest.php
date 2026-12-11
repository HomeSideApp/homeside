<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithTwoFactor(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        ])->save();

        return $user;
    }

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = $this->createUserWithTwoFactor();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
    }

    public function test_users_without_two_factor_never_get_a_session_from_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // The password is only the first factor. Without an enrolled OTP the
        // person is handed an enrolment step instead of a session (this used
        // to be a flat refusal; the contract now closes that dead end).
        $this->assertGuest();
        $response->assertRedirect();
        $this->assertStringContainsString('auth/bootstrap', (string) $response->headers->get('Location'));
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = $this->createUserWithTwoFactor();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = $this->createUserWithTwoFactor();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_users_are_rate_limited()
    {
        $user = $this->createUserWithTwoFactor();

        $identity = Str::lower($user->email);
        RateLimiter::increment(md5('login'.Str::transliterate($identity).'|127.0.0.1'), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}
