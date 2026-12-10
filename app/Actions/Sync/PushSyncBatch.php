<?php

namespace App\Actions\Sync;

use HomeSide\SyncServer\PushOperations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Runs one offline push batch through the package engine.
 *
 * Re-dispatching each operation swaps the container's `request` binding and the
 * guard user the kernel resolved for the sub-request. The package hands the
 * request binding back but forgets the guards; this app serves the batch through
 * `auth:sanctum`, so the outer request's caller is restored here and the response
 * is built for the caller that actually sent the batch.
 */
final class PushSyncBatch
{
    public function __construct(private readonly PushOperations $push) {}

    /**
     * Run every queued operation and answer one result per operation, in order.
     *
     * @param  Request  $request  The caller's batch request.
     * @param  array<int, array{op_id: string, method: string, path: string, idempotency_key: string, body?: array<string, mixed>}>  $operations  The queued operations.
     * @return array<int, array{op_id: string, status: string, status_code: int, body: mixed}> The results, in request order.
     */
    public function execute(Request $request, array $operations): array
    {
        // The published batch contract forwards only the caller's token and each
        // operation's own key: a version travels in the operation body or query,
        // never in a batch header. The engine would otherwise copy a batch-level
        // `If-Unmodified-Since` onto every sub-request and turn writes that used
        // to apply into stale conflicts.
        $request->headers->remove('If-Unmodified-Since');

        $caller = $request->user();

        try {
            return $this->push->execute($request, $operations);
        } finally {
            if ($caller !== null && app()->bound('auth')) {
                Auth::guard('sanctum')->setUser($caller);
            }
        }
    }
}
