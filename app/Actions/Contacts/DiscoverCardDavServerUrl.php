<?php

namespace App\Actions\Contacts;

use App\Services\Contacts\Providers\CardDavContactProvider;

/**
 * Resolves the CardDAV server URL for a domain + credentials without persisting
 * anything. Shared by the web draft probe and the mobile API.
 */
final class DiscoverCardDavServerUrl
{
    public function __construct(private readonly CardDavContactProvider $provider) {}

    /**
     * @throws \Exception When the domain has no discoverable CardDAV server.
     */
    public function execute(string $domain, string $username, string $appPassword): string
    {
        return $this->provider->discoverServerUrl($domain, $username, $appPassword);
    }
}
