<?php

namespace App\Jobs;

use App\Models\Recipe;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Removes the collection assignment from recipes that belonged to deleted
 * collections, then reconciles recipe references.
 */
final class DetachRecipesFromDeletedCollections implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @param array<int, string> $collectionIds */
    public function __construct(public array $collectionIds = []) {}

    public function handle(): void
    {
        $ids = array_values(array_filter(
            $this->collectionIds,
            fn (string $id): bool => $id !== '',
        ));

        if ($ids !== []) {
            Recipe::query()
                ->whereIn('collection_id', $ids)
                ->update(['collection_id' => null]);
        }

        ReconcileRecipeReferences::dispatch();
    }
}
