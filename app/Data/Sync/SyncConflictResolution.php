<?php

namespace App\Data\Sync;

/**
 * What the server does with a stale write once a resolver has answered.
 *
 * `reject()` keeps the 409 the client already knows, `accept()` lets the
 * incoming write through, and `accepted()` lets it through with the payload the
 * resolver merged over it. A merge without a payload is the same as an accept.
 */
final readonly class SyncConflictResolution
{
    /**
     * Create an immutable resolution.
     *
     * @param  SyncConflictDecision  $decision  What to do with the write.
     * @param  array<string, mixed>|null  $mergedPayload  The payload to merge over the incoming one, when the decision is `Merge`.
     * @return void This constructor does not return a value.
     */
    private function __construct(
        public SyncConflictDecision $decision,
        public ?array $mergedPayload = null,
    ) {}

    /**
     * Keep the conflict: the write stays a `409 stale_write` resolved by hand.
     */
    public static function reject(): self
    {
        return new self(SyncConflictDecision::Reject);
    }

    /**
     * Apply the incoming write over the live row.
     */
    public static function accept(): self
    {
        return new self(SyncConflictDecision::Accept);
    }

    /**
     * Apply a payload the resolver merged over the incoming one.
     *
     * @param  array<string, mixed>  $mergedPayload  The input keys to replace in the incoming payload.
     */
    public static function accepted(array $mergedPayload): self
    {
        return new self(SyncConflictDecision::Merge, $mergedPayload);
    }
}
