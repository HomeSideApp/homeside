<?php

namespace App\Http\Resources\Inventory\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Resolves inventory resource URLs against the web or API route names when registered,
 * falling back to the conventional path so resources stay serializable during tests.
 */
trait BuildsInventoryUrls
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    protected function inventoryUrl(Request $request, string $name, array $parameters, string $fallbackPath): string
    {
        $isApi = $request->routeIs('api.v1.*');
        $routeName = ($isApi ? 'api.v1.' : '').$name;

        if (Route::has($routeName)) {
            return route($routeName, $parameters);
        }

        $path = ($isApi ? 'api/v1/' : '').ltrim($fallbackPath, '/');

        return url($path);
    }
}
