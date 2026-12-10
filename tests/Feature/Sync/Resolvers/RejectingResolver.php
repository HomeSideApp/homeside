<?php

namespace Tests\Feature\Sync\Resolvers;

use HomeSide\SyncServer\Contracts\SyncConflictResolver;
use HomeSide\SyncServer\Data\SyncConflictContext;
use HomeSide\SyncServer\Data\SyncConflictResolution;

/**
 * Un resolver de prueba que conserva el conflicto manual.
 */
final class RejectingResolver implements SyncConflictResolver
{
    public function resolve(SyncConflictContext $context): SyncConflictResolution
    {
        return SyncConflictResolution::reject();
    }
}
