<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SyncContactSourceJob;
use App\Models\ContactSource;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

/**
 * Mobile Google Contacts handshake: API start -> public stateless callback ->
 * deep link with one-time handoff -> API claim.
 */
class GoogleContactsMobileOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create(['email' => 'lucia@example.com']);
        $this->user->assignRole('user');
        Sanctum::actingAs($this->user);
    }

    /** @return array{url: string, state: string} */
    private function connect(): array
    {
        $response = $this->postJson(route('api.v1.contact-sources.google.connect'))->assertOk();
        $url = (string) $response->json('data.url');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return ['url' => $url, 'state' => (string) ($query['state'] ?? '')];
    }

    private function fakeGoogle(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-sub-1',
            'email' => 'lucia@example.com',
            'email_verified' => true,
            'token' => 'access-token',
            'refreshToken' => 'refresh-token',
            'expiresIn' => 3600,
        ]));
    }

    public function test_connect_returns_the_google_authorization_url_with_state(): void
    {
        ['url' => $url, 'state' => $state] = $this->connect();

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        $this->assertNotSame('', $state);
        $this->assertStringContainsString('contacts.readonly', urldecode($url));
        $this->assertStringContainsString('access_type=offline', $url);
        $this->assertStringContainsString(urlencode(route('contacts.google.oauth.callback')), $url);
    }

    public function test_callback_creates_the_source_and_complete_claims_it_once(): void
    {
        Queue::fake();
        $this->fakeGoogle();

        ['state' => $state] = $this->connect();

        $callback = $this->get(route('contacts.google.oauth.callback', ['state' => $state, 'code' => 'code-1']));
        $location = (string) $callback->headers->get('Location');

        $this->assertStringStartsWith('homeshop://oauth/google?status=ok&handoff=', $location);
        $this->assertStringNotContainsString('access-token', $location);
        $this->assertStringNotContainsString('refresh-token', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $handoff = (string) ($query['handoff'] ?? '');

        $source = ContactSource::query()->where('provider', 'google')->firstOrFail();
        $this->assertSame('lucia@example.com', $source->name);
        $this->assertSame('google-sub-1', $source->provider_configuration['google_sub'] ?? null);
        $this->assertSame('access-token', $source->encrypted_tokens['access_token'] ?? null);
        $this->assertDatabaseHas('contact_collections', ['contact_source_id' => $source->id, 'remote_id' => 'all', 'enabled' => true]);
        Queue::assertPushed(SyncContactSourceJob::class);

        $this->postJson(route('api.v1.contact-sources.google.complete'), ['handoff' => $handoff])
            ->assertOk()
            ->assertJsonPath('data.id', $source->id)
            ->assertJsonPath('data.provider', 'google');

        $this->postJson(route('api.v1.contact-sources.google.complete'), ['handoff' => $handoff])
            ->assertUnprocessable();
    }

    public function test_callback_errors_redirect_to_the_deep_link(): void
    {
        ['state' => $state] = $this->connect();

        $denied = $this->get(route('contacts.google.oauth.callback', ['state' => $state, 'error' => 'access_denied']));
        $this->assertStringStartsWith('homeshop://oauth/google?status=error&code=denied', (string) $denied->headers->get('Location'));

        $bogus = $this->get(route('contacts.google.oauth.callback', ['state' => 'not-a-state', 'code' => 'code-1']));
        $this->assertStringStartsWith('homeshop://oauth/google?status=error&code=state', (string) $bogus->headers->get('Location'));
    }

    public function test_complete_rejects_a_handoff_from_another_user(): void
    {
        Queue::fake();
        $this->fakeGoogle();
        ['state' => $state] = $this->connect();

        $location = (string) $this->get(route('contacts.google.oauth.callback', ['state' => $state, 'code' => 'code-1']))->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $other = User::factory()->create();
        $other->assignRole('user');
        Sanctum::actingAs($other);

        $this->postJson(route('api.v1.contact-sources.google.complete'), ['handoff' => (string) ($query['handoff'] ?? '')])
            ->assertUnprocessable();
    }
}
