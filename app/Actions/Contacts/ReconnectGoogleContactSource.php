<?php

namespace App\Actions\Contacts;

use App\Jobs\SyncContactSourceJob;
use App\Models\ContactSource;

/**
 * Refreshes the tokens of an existing Google Contacts source and resyncs it.
 */
final class ReconnectGoogleContactSource
{
    public function execute(ContactSource $source, string $accessToken, string $refreshToken, int $expiresIn): ContactSource
    {
        $source->update([
            'encrypted_tokens' => ['access_token' => $accessToken, 'refresh_token' => $refreshToken],
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
            'sync_enabled' => true,
            'last_sync_status' => null,
            'last_sync_error' => null,
        ]);

        SyncContactSourceJob::dispatch($source->id);

        return $source;
    }
}
