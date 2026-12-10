<?php

namespace App\Services\Sync\Streams;

use App\Models\User;
use App\Support\HouseholdAccess;
use HomeSide\SyncServer\Streams\EloquentStream;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Base stream for the app's buckets: every one of them is scoped to the caller.
 *
 * The engine asks a stream for its page, not for a caller, so the visibility of a
 * bucket is resolved from the request being served when the page is queried. That
 * keeps the stream instances stateless and repeatable across requests.
 */
abstract class CallerScopedStream extends EloquentStream
{
    /**
     * @param  class-string<Model>  $model  The model that backs the bucket.
     */
    public function __construct(string $model, protected readonly HouseholdAccess $householdAccess)
    {
        parent::__construct($model, function (Builder $query): void {
            $this->applyVisibility($query);
        });
    }

    /**
     * Add the visibility predicates of this bucket to its query.
     *
     * @param  Builder<Model>  $query  The page query, before the keyset predicate.
     */
    abstract protected function applyVisibility(Builder $query): void;

    /**
     * The caller whose visibility this page is built for.
     */
    protected function caller(): ?User
    {
        $user = request()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Restrict a list query to the caller's personal lists plus their household lists.
     *
     * @param  Builder<*>  $query  The list query, or the id subquery of a dependent bucket.
     */
    protected function restrictToListVisibility(Builder $query, User $user): void
    {
        $query->where(function (Builder $nested) use ($user): void {
            $nested->where(function (Builder $personal) use ($user): void {
                $personal->whereNull('household_id')->where('created_by', $user->id);
            })->orWhereIn('household_id', $this->householdAccess->householdIds($user, 'shopping_lists'));
        });
    }
}
