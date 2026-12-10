<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SyncChangesRequest;
use HomeSide\SyncServer\SyncChanges;
use Illuminate\Http\JsonResponse;

/**
 * Serves the offline delta feed consumed by the mobile outbox.
 */
final class SyncController extends Controller
{
    /**
     * Return every visible row changed after the given opaque cursor.
     */
    public function changes(SyncChangesRequest $request, SyncChanges $changes): JsonResponse
    {
        return response()->json([
            'data' => $this->withoutHouseholdTombstones(
                $changes->execute($request, $request->since(), $request->limit()),
            ),
        ]);
    }

    /**
     * Drop the empty `households` tombstone bucket from the published page.
     *
     * `households` never tombstones anything — its table keeps no deleted row — so
     * the published body lists only the three soft-deletable buckets, exactly as
     * the clients already read it.
     *
     * @param  array{cursor: string, has_more: bool, changes: array<string, array<int, mixed>>, deleted: array<string, array<int, string>>}  $page  The page the engine built.
     * @return array{cursor: string, has_more: bool, changes: array<string, array<int, mixed>>, deleted: array<string, array<int, string>>} The published page.
     */
    private function withoutHouseholdTombstones(array $page): array
    {
        unset($page['deleted']['households']);

        return $page;
    }
}
