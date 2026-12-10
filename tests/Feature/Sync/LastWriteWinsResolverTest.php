<?php

namespace Tests\Feature\Sync;

use App\Models\ListItem;
use App\Models\User;
use HomeSide\SyncServer\Data\SyncConflictContext;
use HomeSide\SyncServer\Data\SyncConflictDecision;
use HomeSide\SyncServer\Resolvers\LastWriteWinsResolver;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Covers the shipped-but-unregistered last-write-wins resolver: it accepts only
 * when the version the write declares is newer than the live row's.
 *
 * It is exercised directly, without the HTTP stack, because the stale-write
 * middleware only consults a resolver once the live row is already newer: the
 * "incoming is newer" branch can never be reached through it.
 */
class LastWriteWinsResolverTest extends TestCase
{
    public function test_an_incoming_version_newer_than_the_live_row_is_accepted(): void
    {
        $resolution = (new LastWriteWinsResolver)->resolve($this->context(
            live: '2026-01-01T10:00:00+00:00',
            incoming: '2026-01-01T10:05:00+00:00',
        ));

        $this->assertSame(SyncConflictDecision::Accept, $resolution->decision);
        $this->assertNull($resolution->mergedPayload);
    }

    public function test_an_incoming_version_older_than_the_live_row_is_rejected(): void
    {
        $resolution = (new LastWriteWinsResolver)->resolve($this->context(
            live: '2026-01-01T10:05:00+00:00',
            incoming: '2026-01-01T10:00:00+00:00',
        ));

        $this->assertSame(SyncConflictDecision::Reject, $resolution->decision);
    }

    public function test_an_incoming_version_equal_to_the_live_row_is_rejected(): void
    {
        // Sin ganancia no hay "última escritura": el empate se resuelve a mano.
        $resolution = (new LastWriteWinsResolver)->resolve($this->context(
            live: '2026-01-01T10:00:00+00:00',
            incoming: '2026-01-01T10:00:00+00:00',
        ));

        $this->assertSame(SyncConflictDecision::Reject, $resolution->decision);
    }

    public function test_a_write_without_a_version_is_rejected(): void
    {
        $resolution = (new LastWriteWinsResolver)->resolve($this->context(
            live: '2026-01-01T10:00:00+00:00',
            incoming: null,
        ));

        $this->assertSame(SyncConflictDecision::Reject, $resolution->decision);
    }

    private function context(string $live, ?string $incoming): SyncConflictContext
    {
        $item = new ListItem;
        $item->updated_at = Carbon::parse($live);

        return new SyncConflictContext(
            entityKey: 'list_item',
            model: $item,
            payload: ['quantity' => 3],
            version: $incoming === null ? null : Carbon::parse($incoming),
            operationId: 'lww-unit',
            user: new User,
        );
    }
}
