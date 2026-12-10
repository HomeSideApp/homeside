<?php

namespace Tests\Feature\Sync\Resolvers;

use App\Contracts\SyncConflictResolver;
use App\Data\Sync\SyncConflictContext;
use App\Data\Sync\SyncConflictResolution;

/**
 * Un resolver de prueba que guarda el contexto recibido y deja pasar la escritura.
 */
final class CapturingResolver implements SyncConflictResolver
{
    public static ?SyncConflictContext $last = null;

    public function resolve(SyncConflictContext $context): SyncConflictResolution
    {
        self::$last = $context;

        return SyncConflictResolution::accept();
    }
}
