<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Marks the authenticated user's in-app notifications as read.
 */
final class NotificationController extends Controller
{
    public function read(Request $request, string $notification): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $owned = $user->notifications()->whereKey($notification)->firstOrFail();
        $owned->markAsRead();

        $data = $owned->data;
        $url = $data['url'] ?? null;
        if (is_string($url) && $url !== '') {
            return redirect()->to($url);
        }

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
