<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactSourceResource;
use App\Models\ContactSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Google Contacts OAuth handshake for mobile: start the authorization URL and
 * claim the created source with the one-time handoff token.
 */
final class GoogleContactSourceController extends Controller
{
    public function connect(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $state = Str::random(64);

        Cache::put(
            'google-contact-state:'.hash('sha256', $state),
            ['user_id' => $user->id],
            now()->addMinutes(10),
        );

        $query = http_build_query([
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => route('contacts.google.oauth.callback'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/contacts.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return response()->json(['data' => [
            'url' => 'https://accounts.google.com/o/oauth2/v2/auth?'.$query,
        ]]);
    }

    public function complete(Request $request): JsonResource|JsonResponse
    {
        $validated = $request->validate(['handoff' => ['required', 'string', 'max:200']]);
        $user = $this->authenticatedUser($request);

        $entry = Cache::pull('google-contact-handoff:'.hash('sha256', (string) $validated['handoff']));

        if (! is_array($entry) || ($entry['user_id'] ?? null) !== $user->id) {
            return response()->json(['message' => __('app.errors.google_handoff_invalid')], 422);
        }

        $source = ContactSource::query()->with('collections')->find($entry['source_id'] ?? null);

        if ($source === null) {
            return response()->json(['message' => __('app.errors.google_handoff_invalid')], 422);
        }

        return new ContactSourceResource($source);
    }
}
