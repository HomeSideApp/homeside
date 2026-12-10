<?php

namespace App\Contracts;

use App\Data\Sync\SyncConflictContext;
use App\Data\Sync\SyncConflictResolution;

/**
 * Contract for a pluggable answer to an offline write that conflicts.
 *
 * An offline client edits a copy of a row, queues the write and pushes it later.
 * When the version it edited from is behind the live row the default answer is
 * `409 stale_write` with the live row, so the user resolves the conflict by
 * hand. A host may register one resolver per entity to answer that conflict
 * automatically instead; nothing is registered by default, so an installation
 * that does not opt in keeps the manual behaviour byte for byte.
 *
 * A resolver only ever sees a write that was already refused as stale, and it is
 * never asked about a write that is on the row's current version.
 */
interface SyncConflictResolver
{
    /**
     * Decide what a stale write becomes.
     *
     * @param  SyncConflictContext  $context  The live row, the incoming payload and the version it was based on.
     * @return SyncConflictResolution What to answer: keep the conflict, apply the incoming write, or apply a merged payload.
     */
    public function resolve(SyncConflictContext $context): SyncConflictResolution;
}
