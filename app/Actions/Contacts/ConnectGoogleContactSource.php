<?php

namespace App\Actions\Contacts;

use App\Jobs\SyncContactSourceJob;
use App\Models\ContactSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a Google Contacts source with its default "all" address book and
 * dispatches the first sync. Shared by the web draft flow and the mobile API.
 */
final class ConnectGoogleContactSource
{
    /**
     * @param  array{sub: string, email: string, access_token: string, refresh_token: string, expires_in: int}  $identity
     */
    public function execute(User $user, array $identity, string $name, string $favoriteLabel): ContactSource
    {
        $source = DB::transaction(function () use ($user, $identity, $name, $favoriteLabel): ContactSource {
            $source = ContactSource::create([
                'user_id' => $user->id,
                'provider' => 'google',
                'name' => $name,
                'authentication_type' => 'oauth2',
                'encrypted_tokens' => [
                    'access_token' => $identity['access_token'],
                    'refresh_token' => $identity['refresh_token'],
                ],
                'token_expires_at' => now()->addSeconds(max(60, $identity['expires_in'])),
                'provider_configuration' => [
                    'google_sub' => $identity['sub'],
                    'google_email' => $identity['email'],
                    'favorite_label' => trim($favoriteLabel),
                ],
                'enabled' => true,
                'sync_enabled' => true,
            ]);
            $source->collections()->create([
                'remote_id' => 'all',
                'remote_href' => 'people/me/connections',
                'name' => 'Todos los contactos',
                'read_only' => true,
                'enabled' => true,
            ]);

            return $source;
        });

        SyncContactSourceJob::dispatch($source->id);

        return $source;
    }
}
