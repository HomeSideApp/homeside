<?php

namespace App\Http\Requests\Inventory;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base precognition-friendly request for household inventory writes.
 */
abstract class InventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $household = $this->household();

        if ($user === null || $household === null) {
            return false;
        }

        if (! app(HouseholdAccess::class)->allows($user, $household, 'inventory', true)) {
            return false;
        }

        return $this->authorizeResource($user, $household);
    }

    protected function authorizeResource(User $user, Household $household): bool
    {
        return true;
    }

    protected function household(): ?Household
    {
        $routeHousehold = $this->route('household');

        if ($routeHousehold instanceof Household) {
            return $routeHousehold;
        }

        return is_string($routeHousehold)
            ? Household::query()->find($routeHousehold)
            : null;
    }

    protected function householdId(): ?string
    {
        return $this->household()?->id;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel|null
     */
    protected function routeModel(string $parameter, string $class): ?Model
    {
        $value = $this->route($parameter);
        if ($value === null && $parameter === 'task') {
            $value = $this->route('maintenance_task') ?? $this->route('maintenanceTask');
        }
        if ($value === null && $parameter === 'item') {
            $value = $this->route('inventory_item') ?? $this->route('inventoryItem');
        }
        if ($value instanceof $class) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            return $class::query()->find($value);
        }

        return null;
    }

    protected function authorizeRouteItem(Household $household): bool
    {
        $item = $this->routeModel('item', InventoryItem::class);

        return $item !== null && $item->household_id === $household->id;
    }

    /**
     * @param  class-string<Model>  $class
     */
    protected function authorizeNestedResource(string $parameter, string $class, Household $household): bool
    {
        $model = $this->routeModel($parameter, $class);
        if ($model !== null) {
            $itemId = $model->getAttribute('inventory_item_id');

            return is_string($itemId)
                && InventoryItem::query()->where('household_id', $household->id)->whereKey($itemId)->exists();
        }

        return $this->authorizeRouteItem($household);
    }
}
