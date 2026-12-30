<?php

namespace App\Http\Resources\Tasks\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Resolves task resource URLs against the web or API route names when registered,
 * falling back to conventional paths so resources stay serializable in tests.
 */
trait BuildsTaskUrls
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    protected function taskUrl(Request $request, string $name, array $parameters, string $fallbackPath): string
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
