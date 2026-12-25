<?php

namespace App\Http\Middleware;

use App\Contracts\EntitlementGate;
use App\Enums\AppLocale;
use App\Enums\HouseholdAccessProfile;
use App\Http\Resources\Households\HouseholdInvitationResource;
use App\Http\Resources\Households\HouseholdResource;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Features resolved from the entitlement port for this request.
     *
     * The shared prop is lazy, so this memo keeps the port -- and the plan
     * lookup behind it -- evaluated once per request instead of once per prop
     * read.
     *
     * @var array<string, bool>|null
     */
    private ?array $resolvedFeatures = null;

    private bool $featuresResolved = false;

    /**
     * Determine the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return ?string A string value.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Defines the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return array An array of data.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'householdAccessDefaults' => fn () => collect(HouseholdAccessProfile::cases())
                ->mapWithKeys(fn (HouseholdAccessProfile $profile): array => [$profile->value => $profile->permissions()])
                ->all(),
            'localization' => [
                'locale' => app()->getLocale(),
                'fallbackLocale' => config('app.fallback_locale'),
                'supportedLocales' => AppLocale::options(),
            ],
            'auth' => [
                'user' => $user,
                'permissions' => fn () => $user
                    ? $user->getPermissionRouteNames()->toArray()
                    : [],
                'roles' => fn () => $user
                    ? $user->getRoleNames()->toArray()
                    : [],
            ],
            // Only the effective feature flags cross to the client: enough for the
            // navigation to stop advertising modules the plan denies, and nothing
            // about pricing, plans or billing. Null means "no plan system here",
            // which the client reads as "show everything".
            'entitlement' => [
                'features' => fn (): ?array => $this->entitlementFeatures($user),
            ],
            'householdContext' => [
                'active' => fn () => $this->resolveActiveHousehold($request, $user),
                'enabledModules' => fn () => $this->resolveEnabledModules($request, $user),
                'capabilities' => fn () => ($user && ($household = $this->resolveActiveHousehold($request, $user))) ? app(HouseholdAccess::class)->capabilities($user, $household) : [],
                'canManage' => fn () => ($user && ($household = $this->resolveActiveHousehold($request, $user))) ? app(HouseholdAccess::class)->manages($user, $household) : false,
                'households' => fn () => $user?->households_enabled
                    ? HouseholdResource::collection(
                        $user->households()->withCount('members')->with('modules')->get()
                    )->resolve()
                    : [],
            ],
            'pendingInvitations' => fn () => $user?->households_enabled
                ? HouseholdInvitationResource::collection(
                    HouseholdInvitation::where('email', $user->email)
                        ->pending()
                        ->with('household')
                        ->get()
                )->resolve()
                : [],
            'notifications' => fn (): array => $this->resolveNotifications($user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Resolve the authenticated user's latest in-app notifications for the bell dropdown.
     *
     * @return array{unread_count: int, items: list<array{id: string, type: string, title: string|null, message: string|null, url: string|null, read_at: string|null, created_at: string|null}>}
     */
    private function resolveNotifications(?User $user): array
    {
        if (! $user) {
            return ['unread_count' => 0, 'items' => []];
        }

        $items = [];
        foreach ($user->notifications()->latest()->limit(10)->get() as $notification) {
            $data = $notification->data;

            $items[] = [
                'id' => (string) $notification->id,
                'type' => (string) ($data['type'] ?? $notification->type),
                'title' => isset($data['title']) ? (string) $data['title'] : null,
                'message' => isset($data['message']) ? (string) $data['message'] : null,
                'url' => isset($data['url']) ? (string) $data['url'] : null,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ];
        }

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
        ];
    }

    /**
     * Resolve the authenticated user's effective feature flags through the port.
     *
     * @return array<string, bool>|null Feature key => enabled, or null for guests and when no entitlement system applies.
     */
    private function entitlementFeatures(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        if (! $this->featuresResolved) {
            $this->featuresResolved = true;
            $this->resolvedFeatures = app(EntitlementGate::class)->features($user);
        }

        return $this->resolvedFeatures;
    }

    /**
     * Resolve the active household from request attributes, route parameter, or database.
     */
    private function resolveActiveHousehold(Request $request, ?User $user): ?Household
    {
        if (! $user || ! $user->households_enabled) {
            return null;
        }

        // 1. Desde request attributes (si EnsureUserHasHousehold ya ejecutó)
        $fromAttributes = $request->attributes->get('household');
        if ($fromAttributes instanceof Household) {
            return app(HouseholdAccess::class)->membership($user, $fromAttributes) !== null ? $fromAttributes : null;
        }

        // 2. Desde el parámetro de ruta (route model binding)
        $routeHousehold = $request->route('household');
        if ($routeHousehold instanceof Household) {
            return app(HouseholdAccess::class)->membership($user, $routeHousehold) !== null ? $routeHousehold : null;
        }
        if (is_string($routeHousehold)) {
            return app(HouseholdAccess::class)->membership($user, $routeHousehold)?->household;
        }

        // 3. Fallback a active_household_id en BD
        if ($user->active_household_id) {
            return app(HouseholdAccess::class)->membership($user, $user->active_household_id)?->household;
        }

        return null;
    }

    /**
     * Resolve the enabled module names for the active household.
     *
     * @return list<string>
     */
    private function resolveEnabledModules(Request $request, ?User $user): array
    {
        $household = $this->resolveActiveHousehold($request, $user);

        if (! $household) {
            return [];
        }

        return $household->modules()
            ->where('enabled', true)
            ->pluck('module')
            ->map(fn (mixed $module): string => (string) $module)
            ->values()
            ->all();
    }
}
