<?php

namespace App\Data\Sync;

/**
 * The three answers a conflict resolver may give.
 *
 * `Reject` is the default behaviour and never needs a resolver: the write stays
 * a `409 stale_write` the user resolves by hand. `Accept` applies the incoming
 * write over the live row. `Merge` applies the payload the resolver built.
 */
enum SyncConflictDecision: string
{
    case Reject = 'reject';
    case Accept = 'accept';
    case Merge = 'merge';
}
