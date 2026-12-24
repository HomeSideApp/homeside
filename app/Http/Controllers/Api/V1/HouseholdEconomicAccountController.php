<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Economy\ArchiveEconomicAccount;
use App\Actions\Economy\CreateEconomicAccount;
use App\Actions\Economy\DeleteEconomicAccount;
use App\Actions\Economy\GetAccountBalances;
use App\Actions\Economy\UpdateEconomicAccount;
use App\Data\Economy\EconomicAccountData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArchiveEconomicAccountRequest;
use App\Http\Requests\DeleteEconomicAccountRequest;
use App\Http\Requests\IndexEconomicAccountsRequest;
use App\Http\Requests\StoreEconomicAccountRequest;
use App\Http\Requests\UpdateEconomicAccountRequest;
use App\Http\Requests\ViewEconomicAccountRequest;
use App\Http\Resources\Economy\EconomicAccountResource;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Household-scoped accounts: the viewer's personal accounts plus the household common ones.
 */
final class HouseholdEconomicAccountController extends Controller
{
    public function index(
        IndexEconomicAccountsRequest $request,
        Household $household,
        GetAccountBalances $balances,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);

        $accounts = EconomicAccount::query()
            ->where(function ($nested) use ($user, $household): void {
                $nested->where(function ($personal) use ($user): void {
                    $personal->whereNull('household_id')->where('user_id', $user->id);
                })->orWhere('household_id', $household->id);
            })
            ->with('paymentMethods')
            ->when($request->input('search'), fn ($builder, $search) => $builder
                ->where('name', 'like', '%'.$search.'%'))
            ->when($request->input('currency'), fn ($builder, $currency) => $builder
                ->where('currency', strtoupper((string) $currency)))
            ->when($request->input('payment_method_id'), fn ($builder, $methodId) => $builder
                ->whereHas('paymentMethods', fn ($methodQuery) => $methodQuery
                    ->whereKey($methodId)))
            ->when(
                $request->input('include_archived') !== '1',
                fn ($builder) => $builder->active(),
            )
            ->orderBy('archived_at')
            ->orderBy('name')
            ->get();

        $resolved = $balances->execute($user, $accounts);

        return response()->json([
            'data' => $accounts
                ->map(fn (EconomicAccount $account): array => (new EconomicAccountResource($account))
                    ->additional(['balance_minor' => $resolved[$account->id] ?? 0])
                    ->resolve($request))
                ->values()
                ->all(),
        ]);
    }

    public function store(
        StoreEconomicAccountRequest $request,
        Household $household,
        CreateEconomicAccount $action,
    ): JsonResponse {
        $user = $this->authenticatedUser($request);
        $validated = $request->validated();

        if ($this->wantsCommon($validated)) {
            $validated['household_id'] = $household->id;
            $account = $action->execute(EconomicAccountData::fromArray($validated), $user, $household);
        } else {
            $validated['household_id'] = null;
            $account = $action->execute(EconomicAccountData::fromArray($validated), $user);
        }

        return EconomicAccountResource::make($this->withBalance($account, $user))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        ViewEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        GetAccountBalances $balances,
    ): EconomicAccountResource {
        $user = $this->authenticatedUser($request);
        $resolved = $balances->execute($user, collect([$account]));

        return (new EconomicAccountResource($account->load(['paymentMethods', 'cryptoAsset'])))
            ->additional(['balance_minor' => $resolved[$account->id] ?? 0]);
    }

    public function update(
        UpdateEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        UpdateEconomicAccount $action,
    ): EconomicAccountResource {
        $user = $this->authenticatedUser($request);
        $validated = $request->validated();

        if ($this->wantsCommon($validated) || $this->wantsPersonal($validated)) {
            $validated['household_id'] = $this->wantsCommon($validated) ? $household->id : null;
        }

        $account = $action->execute($account, EconomicAccountData::fromArray($validated), $user);

        return $this->withBalance($account, $user);
    }

    public function archive(
        ArchiveEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        ArchiveEconomicAccount $action,
    ): EconomicAccountResource {
        $user = $this->authenticatedUser($request);
        $archived = filter_var($request->input('archived', true), FILTER_VALIDATE_BOOL);
        $account = $action->execute($account, $archived, $user);

        return new EconomicAccountResource($account->load('paymentMethods'));
    }

    public function destroy(
        DeleteEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        DeleteEconomicAccount $action,
    ): Response {
        $action->execute($account, $this->authenticatedUser($request));

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function wantsCommon(array $validated): bool
    {
        return in_array($validated['scope'] ?? null, ['common', 'household'], true)
            || filter_var($validated['is_household_common'] ?? false, FILTER_VALIDATE_BOOL)
            || (isset($validated['household_id']) && is_string($validated['household_id']) && $validated['household_id'] !== '');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function wantsPersonal(array $validated): bool
    {
        return ($validated['scope'] ?? null) === 'personal';
    }

    private function withBalance(EconomicAccount $account, User $user): EconomicAccountResource
    {
        $account->load(['paymentMethods', 'cryptoAsset']);
        $resolved = app(GetAccountBalances::class)->execute($user, collect([$account]));

        return (new EconomicAccountResource($account))
            ->additional(['balance_minor' => $resolved[$account->id] ?? 0]);
    }
}
