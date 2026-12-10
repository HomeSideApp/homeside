<?php

namespace App\Http\Middleware;

use App\Actions\Economy\GetEconomicTransaction;
use App\Models\EconomicTransaction;
use App\Models\ListItem;
use Closure;
use HomeSide\SyncServer\Http\Middleware\EnsureWriteIsNotStale as SyncServerEnsureWriteIsNotStale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Route;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

/**
 * The app's adapter over the package's stale-write guard.
 *
 * The published contract of `409 stale_write` is not the package's alone: the
 * `data` member carries the live row with the relations this app publishes, and
 * an item whose list the caller cannot write has to answer `403` instead of a
 * `409` that would disclose a foreign row. Both are app decisions, so this
 * middleware owns them and delegates everything else — reading the version the
 * write is based on, resolving the guarded target, consulting a configured
 * resolver — to `HomeSide\SyncServer\Http\Middleware\EnsureWriteIsNotStale`.
 *
 * The relations are loaded only once the delegate answered a stale conflict, so
 * the happy path of an offline write stays free of the extra queries.
 */
final class EnsureWriteIsNotStale
{
    public function __construct(
        private readonly SyncServerEnsureWriteIsNotStale $delegate,
        private readonly GetEconomicTransaction $getEconomicTransaction,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $target = $this->target($request);

        if ($target !== null && ! $this->mayWrite($request, $target[0])) {
            // A row the caller may not write is left alone: the endpoint's own
            // authorization answers for it, so this middleware never discloses a
            // resource through the 409 body.
            return $next($request);
        }

        $response = $this->delegate->handle($request, $next);

        return $target === null ? $response : $this->withLiveRow($request, $target, $response);
    }

    /**
     * Resolve the guarded route parameter, its model and the resource that publishes it.
     *
     * @return array{0: Model, 1: class-string<JsonResource>}|null The guarded row and its resource.
     */
    private function target(Request $request): ?array
    {
        $route = $request->route();
        $targets = config('sync.not_stale.targets');

        if (! $route instanceof Route || ! is_array($targets)) {
            return null;
        }

        foreach ($targets as $parameter => $target) {
            if (! is_string($parameter) || ! is_array($target) || ! $route->hasParameter($parameter)) {
                continue;
            }

            $modelClass = $target['model'] ?? null;
            $resourceClass = $target['resource'] ?? null;

            if (! is_string($modelClass) || ! is_a($modelClass, Model::class, true)) {
                return null;
            }

            if (! is_string($resourceClass) || ! is_a($resourceClass, JsonResource::class, true)) {
                return null;
            }

            $bound = $route->parameter($parameter);
            $model = $bound instanceof $modelClass
                ? $bound
                : $modelClass::query()->whereKey($bound)->first();

            return $model instanceof $modelClass ? [$model, $resourceClass] : null;
        }

        return null;
    }

    /**
     * Determine whether the caller may write the guarded row.
     *
     * List items have no policy of their own: write access comes from the list
     * they belong to. The package's guard only knows per-model policies, so the
     * parent-list rule is checked here, before it can answer a stale conflict.
     * For every other target the package's policy-based check decides.
     */
    private function mayWrite(Request $request, Model $model): bool
    {
        if (! $model instanceof ListItem) {
            return true;
        }

        $user = $request->user();

        if ($user === null) {
            return false;
        }

        $ability = $request->isMethod('DELETE') ? 'delete' : 'update';

        return $model->list !== null && $user->can($ability, $model->list);
    }

    /**
     * Answer the stale conflict with the live row loaded the way this app publishes it.
     *
     * @param  array{0: Model, 1: class-string<JsonResource>}  $target  The guarded row and its resource.
     */
    private function withLiveRow(Request $request, array $target, Response $response): Response
    {
        if (! $response instanceof JsonResponse || $response->getStatusCode() !== 409) {
            return $response;
        }

        $payload = $response->getData();

        if (! $payload instanceof stdClass || ($payload->code ?? null) !== 'stale_write') {
            return $response;
        }

        [$model, $resource] = $target;

        $payload->data = $resource::make($this->loadForClient($model))->resolve($request);

        $response->setData($payload);

        return $response;
    }

    /**
     * Load the relations the resource needs to describe the live row.
     */
    private function loadForClient(Model $model): Model
    {
        if ($model instanceof EconomicTransaction) {
            return $this->getEconomicTransaction->execute($model);
        }

        return $model->load(['product.category', 'store', 'category', 'addedByUser']);
    }
}
