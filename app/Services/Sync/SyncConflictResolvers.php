<?php

namespace App\Services\Sync;

use App\Contracts\SyncConflictResolver;
use InvalidArgumentException;

/**
 * The registry of conflict resolvers the host opted into.
 *
 * `config('sync.conflict_resolvers')` maps an entity key to a resolver class, and
 * an empty array — the shipped default — means every stale write keeps answering
 * `409 stale_write` for the user to resolve. The registry resolves a class on
 * every conflict instead of caching it, so a test or a tenant that changes the
 * configuration gets the resolver it configured.
 *
 * The entity key is deliberately resolved by `entityKeyFor()`: the middleware and
 * the offline push batch both need it, and two maps would drift. A push operation
 * can resolve its own key from the matched route's parameters
 * (`$route->parameterNames()`) and then ask this registry, without the batch
 * changing any behaviour.
 */
final class SyncConflictResolvers
{
    /**
     * The entity key each guarded route parameter belongs to.
     *
     * The middleware guards route parameters, while a host configures a resolver
     * per entity, so the two names have to be bridged in one place.
     *
     * @var array<string, string>
     */
    private const array ENTITY_KEYS = [
        'item' => 'list_item',
        'transaction' => 'economic_transaction',
    ];

    /**
     * Resolve the entity key of a guarded route parameter.
     *
     * @param  string  $routeParameter  The route parameter name (`item`, `transaction`).
     * @return string|null The entity key a resolver is registered under, or null when the parameter is not guarded.
     */
    public static function entityKeyFor(string $routeParameter): ?string
    {
        return self::ENTITY_KEYS[$routeParameter] ?? null;
    }

    /**
     * Resolve the resolver configured for an entity.
     *
     * @param  string  $entityKey  The entity key (`list_item`, `economic_transaction`).
     * @return SyncConflictResolver|null The configured resolver, or null when the entity keeps the manual behaviour.
     *
     * @throws InvalidArgumentException When the configured entry is not a resolver class.
     */
    public function for(string $entityKey): ?SyncConflictResolver
    {
        $configured = config('sync.conflict_resolvers');

        if (! is_array($configured)) {
            return null;
        }

        $resolver = $configured[$entityKey] ?? null;

        if ($resolver === null) {
            return null;
        }

        if (! is_string($resolver) || ! class_exists($resolver)) {
            throw new InvalidArgumentException(sprintf(
                'The sync conflict resolver configured for [%s] is not an existing class.',
                $entityKey,
            ));
        }

        $instance = app($resolver);

        if (! $instance instanceof SyncConflictResolver) {
            throw new InvalidArgumentException(sprintf(
                'The sync conflict resolver configured for [%s] must implement %s.',
                $entityKey,
                SyncConflictResolver::class,
            ));
        }

        return $instance;
    }
}
