<?php

namespace Tests\Feature\Sync\Resolvers;

use HomeSide\SyncServer\Contracts\SyncConflictResolver;
use HomeSide\SyncServer\Data\SyncConflictContext;
use HomeSide\SyncServer\Data\SyncConflictResolution;

/**
 * Un resolver de prueba que fusiona una carga propia sobre la entrante.
 */
final class MergingResolver implements SyncConflictResolver
{
    public function resolve(SyncConflictContext $context): SyncConflictResolution
    {
        return SyncConflictResolution::accepted([
            'quantity' => 42,
            'notes' => 'Fusionado por el resolver',
        ]);
    }
}
