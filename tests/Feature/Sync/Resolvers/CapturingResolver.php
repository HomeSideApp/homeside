<?php

namespace Tests\Feature\Sync\Resolvers;

use HomeSide\SyncServer\Contracts\SyncConflictResolver;
use HomeSide\SyncServer\Data\SyncConflictContext;
use HomeSide\SyncServer\Data\SyncConflictResolution;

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
