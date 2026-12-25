<?php

namespace App\Actions\Contacts;

use App\Models\ContactSource;
use App\Services\Contacts\ContactProviderRegistry;

/**
 * Lists the address books of a CardDAV server using typed credentials only:
 * the draft source lives in memory and nothing is written to the database.
 * Shared by the web "preview"/"test connection" probes and the mobile API.
 */
final class PreviewCardDavCollections
{
    public function __construct(private readonly ContactProviderRegistry $registry) {}

    /**
     * @return list<array{remote_id: string, name: string, read_only: bool}>
     *
     * @throws \Exception When the server or the credentials cannot be validated.
     */
    public function execute(string $serverUrl, string $username, string $password): array
    {
        $raw = $this->registry->for($this->draft($serverUrl, $username, $password))
            ->collections($this->draft($serverUrl, $username, $password));

        return array_values(array_map(static fn ($collection): array => [
            'remote_id' => $collection->remoteId,
            'name' => $collection->name,
            'read_only' => $collection->readOnly,
        ], $raw));
    }

    /**
     * True when the given credentials can list at least the server collections.
     *
     * @throws \Exception
     */
    public function test(string $serverUrl, string $username, string $password): bool
    {
        $source = $this->draft($serverUrl, $username, $password);
        $this->registry->for($source)->collections($source);

        return true;
    }

    private function draft(string $serverUrl, string $username, string $password): ContactSource
    {
        return new ContactSource([
            'provider' => 'carddav',
            'provider_configuration' => ['server_url' => $serverUrl],
            'encrypted_credentials' => ['username' => $username, 'password' => $password],
        ]);
    }
}
