<?php

namespace Tests\Feature\Api\V1;

use App\Actions\Contacts\ImportExternalContact;
use App\Models\Contact;
use App\Models\ContactSource;
use App\Models\User;
use App\Services\Contacts\Providers\VCardParser;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use MStilkerich\CardDavClient\AddressbookCollection;
use MStilkerich\CardDavClient\Services\Discovery;
use Tests\TestCase;

/**
 * API endpoints added for the mobile T7 (Contactos) designs: duplicate
 * detection/merge and CardDAV draft discovery/preview/test reusing the web
 * actions and requests.
 */
class ContactT7ApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('user');
        Sanctum::actingAs($this->user);
    }

    private function source(string $name): ContactSource
    {
        return ContactSource::create([
            'user_id' => $this->user->id,
            'provider' => 'carddav',
            'name' => $name,
            'encrypted_credentials' => ['username' => 'ada', 'password' => 'secret'],
            'provider_configuration' => ['server_url' => 'https://93.184.216.34/dav'],
        ]);
    }

    private function import(ContactSource $source, string $remoteId, string $name, string $email): Contact
    {
        $vcard = "BEGIN:VCARD\r\nVERSION:3.0\r\nFN:".$name."\r\nEMAIL:".$email."\r\nEND:VCARD\r\n";

        return app(ImportExternalContact::class)->execute(
            $source,
            app(VCardParser::class)->parse($vcard, $remoteId),
        )->contact;
    }

    public function test_duplicates_index_and_merge_reuse_the_web_actions(): void
    {
        $firstSource = $this->source('Primera');
        $secondSource = $this->source('Segunda');
        $first = $this->import($firstSource, 'first', 'Ada Primera', 'ada@example.com');
        $second = $this->import($secondSource, 'second', 'Ada Segunda', 'ada@example.com');

        $this->getJson(route('api.v1.contacts.duplicates.index'))
            ->assertOk()
            ->assertJsonPath('data.0.primary.id', $first->id)
            ->assertJsonPath('data.0.duplicates.0.id', $second->id);

        $this->postJson(route('api.v1.contacts.duplicates.store'), [
            'groups' => [['primary_id' => $first->id, 'duplicate_ids' => [$second->id]]],
        ])->assertNoContent();

        $this->assertSame(1, Contact::query()->count());
        $this->assertSame(2, $first->records()->count());
    }

    public function test_carddav_discover_server_preview_and_test_connection(): void
    {
        $discovery = $this->createMock(Discovery::class);
        $discovery->expects($this->once())->method('discoverAddressbooks')->willReturn([]);
        $this->app->instance(Discovery::class, $discovery);

        $this->postJson(route('api.v1.contact-sources.discover-server'), [
            'domain' => '93.184.216.34',
            'username' => 'ada',
            'app_password' => 'secret',
        ])->assertOk()->assertJsonPath('server_url', 'https://93.184.216.34');

        $book = $this->createMock(AddressbookCollection::class);
        $book->method('getName')->willReturn('people');
        $book->method('getUri')->willReturn('/dav/people');
        $discovery = $this->createMock(Discovery::class);
        $discovery->method('discoverAddressbooks')->willReturn([$book]);
        $this->app->instance(Discovery::class, $discovery);

        $this->postJson(route('api.v1.contact-sources.preview'), [
            'provider' => 'carddav',
            'server_url' => 'https://93.184.216.34/dav',
            'username' => 'ada',
            'app_password' => 'secret',
        ])->assertOk()->assertJsonPath('collections.0.name', 'people');

        $this->postJson(route('api.v1.contact-sources.test-connection'), [
            'provider' => 'carddav',
            'server_url' => 'https://93.184.216.34/dav',
            'username' => 'ada',
            'app_password' => 'secret',
        ])->assertOk()->assertJsonPath('data.ok', true);

        $this->assertDatabaseCount('contact_sources', 0);
    }
}
