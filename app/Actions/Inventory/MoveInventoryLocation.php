<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\MoveInventoryLocationData;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a location under another household location and rewrites the whole subtree path.
 */
final class MoveInventoryLocation
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLocation $location, MoveInventoryLocationData $data, User $actor): InventoryLocation
    {
        $household = $this->guard->assertWrite($actor, $location->household_id);

        if ($location->isRoot()) {
            throw ValidationException::withMessages([
                'location' => __('inventory.validation.location_root_protected'),
            ]);
        }

        if ($data->parentId === null) {
            throw ValidationException::withMessages([
                'parent_id' => __('inventory.validation.location_parent_required'),
            ]);
        }

        return DB::transaction(function () use ($location, $data, $household, $actor): InventoryLocation {
            $target = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->find($data->parentId);

            if ($target === null) {
                throw ValidationException::withMessages([
                    'parent_id' => __('inventory.validation.location_parent_invalid'),
                ]);
            }

            if ($target->id === $location->id) {
                throw ValidationException::withMessages([
                    'parent_id' => __('inventory.validation.location_move_self'),
                ]);
            }

            $oldPath = is_string($location->path) && $location->path !== '' ? $location->path : '/'.$location->id.'/';
            $targetPath = is_string($target->path) && $target->path !== '' ? $target->path : '/'.$target->id.'/';
            if (! str_ends_with($targetPath, '/')) {
                $targetPath .= '/';
            }

            if (str_starts_with($targetPath, $oldPath) || $this->isDescendant($location, $target)) {
                throw ValidationException::withMessages([
                    'parent_id' => __('inventory.validation.location_move_descendant'),
                ]);
            }

            $duplicate = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->where('parent_id', $target->id)
                ->whereKeyNot($location->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($location->name)])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => __('inventory.validation.location_name_taken'),
                ]);
            }

            $oldParentId = $location->parent_id;
            $oldDepth = $location->depth;
            $newPath = $targetPath.$location->id.'/';
            $newDepth = $target->depth + 1;

            $location->update([
                'parent_id' => $target->id,
                'path' => $newPath,
                'depth' => $newDepth,
            ]);

            $descendants = InventoryLocation::query()
                ->where('household_id', $household->id)
                ->where('id', '!=', $location->id)
                ->where('path', 'like', $oldPath.'%')
                ->get();

            foreach ($descendants as $descendant) {
                $suffix = substr((string) $descendant->path, strlen($oldPath));
                $descendant->update([
                    'path' => $newPath.$suffix,
                    'depth' => $newDepth + ($descendant->depth - $oldDepth),
                ]);
            }

            $this->activity->execute($household, $location, 'location.moved', $actor, __('inventory.activity.location_moved', ['name' => $location->name]), [
                'old_parent_id' => $oldParentId,
                'new_parent_id' => $target->id,
                'old_path' => $oldPath,
                'new_path' => $newPath,
            ]);

            return $location->refresh();
        });
    }

    private function isDescendant(InventoryLocation $ancestor, InventoryLocation $candidate): bool
    {
        $current = $candidate;
        $guard = 0;
        while ($current !== null && $guard < 100) {
            if ($current->parent_id === $ancestor->id) {
                return true;
            }
            if ($current->parent_id === null) {
                return false;
            }
            $current = InventoryLocation::query()->find($current->parent_id);
            $guard++;
        }

        return false;
    }
}
