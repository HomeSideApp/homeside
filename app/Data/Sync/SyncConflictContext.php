<?php

namespace App\Data\Sync;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What a conflict resolver is told about a stale offline write.
 *
 * Built by the middleware that refused the write, on the server: it carries the
 * live row, the payload the device sent, the version the write was based on and
 * who sent it. The resolver never queries for any of it, so an answer cannot be
 * computed from a row other than the one the client was told about.
 */
final readonly class SyncConflictContext
{
    /**
     * Create an immutable conflict context.
     *
     * @param  string  $entityKey  The registry key of the guarded entity (`list_item`, `economic_transaction`).
     * @param  Model  $model  The live row the write was refused against.
     * @param  array<string, mixed>  $payload  The incoming request payload, as the device sent it.
     * @param  Carbon|null  $version  The version the write is based on, or null when it sent none.
     * @param  string|null  $operationId  The client's idempotency key for this write, when it sent one.
     * @param  User|null  $user  The caller the write belongs to.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        public string $entityKey,
        public Model $model,
        public array $payload,
        public ?Carbon $version,
        public ?string $operationId,
        public ?User $user,
    ) {}
}
