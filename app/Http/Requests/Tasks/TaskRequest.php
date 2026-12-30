<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base precognition-friendly request for household tasks writes.
 */
abstract class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $household = $this->household();

        if ($user === null || $household === null) {
            return false;
        }

        if (! app(HouseholdAccess::class)->allows($user, $household, 'tasks', true)) {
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
        if ($value instanceof $class) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            return $class::query()->find($value);
        }

        return null;
    }

    /**
     * @param  class-string<Model>  $class
     */
    protected function authorizeRouteModel(string $parameter, string $class, Household $household): bool
    {
        $model = $this->routeModel($parameter, $class);

        return $model !== null && $model->getAttribute('household_id') === $household->id;
    }
}
