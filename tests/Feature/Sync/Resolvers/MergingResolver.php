<?php

namespace Tests\Feature\Sync\Resolvers;

use App\Contracts\SyncConflictResolver;
use App\Data\Sync\SyncConflictContext;
use App\Data\Sync\SyncConflictResolution;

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
