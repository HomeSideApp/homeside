<?php

namespace Tests\Feature\Sync\Resolvers;

use App\Contracts\SyncConflictResolver;
use App\Data\Sync\SyncConflictContext;
use App\Data\Sync\SyncConflictResolution;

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
