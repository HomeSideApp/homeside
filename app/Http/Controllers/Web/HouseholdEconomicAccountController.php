<?php

namespace App\Http\Controllers\Web;

use App\Actions\Economy\ArchiveEconomicAccount;
use App\Actions\Economy\CreateEconomicAccount;
use App\Actions\Economy\DeleteEconomicAccount;
use App\Actions\Economy\GetAccountBalances;
use App\Actions\Economy\ListEconomicTransactions;
use App\Actions\Economy\UpdateEconomicAccount;
use App\Data\Economy\EconomicAccountData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArchiveEconomicAccountRequest;
use App\Http\Requests\CreateEconomicAccountFormRequest;
use App\Http\Requests\DeleteEconomicAccountRequest;
use App\Http\Requests\IndexEconomicAccountsRequest;
use App\Http\Requests\ManageEconomicAccountRequest;
use App\Http\Requests\StoreEconomicAccountRequest;
use App\Http\Requests\UpdateEconomicAccountRequest;
use App\Http\Requests\ViewEconomicAccountRequest;
use App\Http\Resources\Economy\EconomicAccountResource;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Http\Resources\Economy\PaymentMethodResource;
use App\Models\CryptoAsset;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the household-scoped accounts page, where members manage their own personal
 * accounts and household administrators manage the household common accounts.
 */
final class HouseholdEconomicAccountController extends Controller
{
    /**
     * List the viewer's personal accounts plus the household common accounts.
     *
     * @param  Household  $household  The routed household.
     * @param  GetAccountBalances  $balances  The action that resolves the account balances.
     * @return Response The Inertia accounts list response.
     */
    public function index(IndexEconomicAccountsRequest $request, Household $household, GetAccountBalances $balances): Response
    {
        $user = $this->authenticatedUser($request);

        $query = EconomicAccount::query()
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
            ->orderBy('name');

        $accounts = $query->get();
        $resolvedBalances = $balances->execute($user, $accounts);
        $paymentMethods = $this->availablePaymentMethods($user, $request);

        return Inertia::render('economy/Accounts/Index', [
            'household' => [
                'id' => $household->id,
                'name' => $household->name,
            ],
            'accounts' => $accounts->map(fn (EconomicAccount $account): array => (new EconomicAccountResource($account))
                ->additional(['balance_minor' => $resolvedBalances[$account->id] ?? 0])
                ->resolve($request))->all(),
            'filters' => $request->only(['search', 'currency', 'payment_method_id', 'include_archived']),
            'payment_methods' => $paymentMethods,
            'paymentMethods' => $paymentMethods,
            'crypto_assets' => $this->cryptoAssets(),
            'cryptoAssets' => $this->cryptoAssets(),
            'can_manage_household' => app(HouseholdAccess::class)->manages($user, $household),
            'totals' => [
                'balance_minor' => collect($resolvedBalances)->sum(),
                'accounts_count' => $accounts->count(),
            ],
        ]);
    }

    /**
     * Show the household account creation form.
     *
     * @return Response The Inertia account creation response.
     */
    public function create(CreateEconomicAccountFormRequest $request, Household $household): Response
    {
        $paymentMethods = $this->availablePaymentMethods($this->authenticatedUser($request), $request);

        return Inertia::render('economy/Accounts/Create', [
            'household' => ['id' => $household->id, 'name' => $household->name],
            'paymentMethods' => $paymentMethods,
            'payment_methods' => $paymentMethods,
            'cryptoAssets' => $this->cryptoAssets(),
        ]);
    }

    /**
     * Persist a personal account or a household common account and redirect back to the list.
     */
    public function store(StoreEconomicAccountRequest $request, Household $household, CreateEconomicAccount $action): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        [$data, $targetHousehold] = $this->accountData($request->validated(), $household);
        $action->execute($data, $user, $targetHousehold);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.account_created')]);

        return to_route('households.economy.accounts.index', $household);
    }

    /**
     * Display a household common or own personal account with its movements.
     */
    public function show(
        ViewEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        GetAccountBalances $balances,
        ListEconomicTransactions $transactions,
    ): Response {
        $user = $this->authenticatedUser($request);
        $resolvedBalances = $balances->execute($user, collect([$account]));
        $movements = $transactions->executePersonal($user, [
            'account_id' => $account->id,
            'perPage' => $request->input('perPage', 15),
        ]);

        return Inertia::render('economy/Accounts/Show', [
            'household' => ['id' => $household->id, 'name' => $household->name],
            'account' => (new EconomicAccountResource($account->load('paymentMethods')))
                ->additional(['balance_minor' => $resolvedBalances[$account->id] ?? 0])
                ->resolve($request),
            'transactions' => EconomicTransactionResource::collection($movements),
            'filters' => $request->only(['perPage']),
        ]);
    }

    /**
     * Show the household account editing form.
     */
    public function edit(ManageEconomicAccountRequest $request, Household $household, EconomicAccount $account): Response
    {
        $paymentMethods = $this->availablePaymentMethods($this->authenticatedUser($request), $request);

        return Inertia::render('economy/Accounts/Edit', [
            'household' => ['id' => $household->id, 'name' => $household->name],
            'account' => (new EconomicAccountResource($account->load(['paymentMethods', 'cryptoAsset'])))->resolve($request),
            'paymentMethods' => $paymentMethods,
            'payment_methods' => $paymentMethods,
            'cryptoAssets' => $this->cryptoAssets(),
        ]);
    }

    /**
     * Apply the validated changes to a personal or common account and redirect back to the list.
     */
    public function update(
        UpdateEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        UpdateEconomicAccount $action,
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $validated = $request->validated();

        if ($this->wantsCommon($validated) || $this->wantsPersonal($validated)) {
            $validated['household_id'] = $this->wantsCommon($validated) ? $household->id : null;
        }

        $action->execute($account, EconomicAccountData::fromArray($validated), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.account_updated')]);

        return to_route('households.economy.accounts.index', $household);
    }

    /**
     * Toggle the archived state of a household-context account.
     */
    public function archive(
        ArchiveEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        ArchiveEconomicAccount $action,
    ): RedirectResponse {
        $archived = filter_var($request->input('archived', true), FILTER_VALIDATE_BOOL);
        $action->execute($account, $archived, $this->authenticatedUser($request));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $archived
                ? __('app.toast.account_archived')
                : __('app.toast.account_restored'),
        ]);

        return to_route('households.economy.accounts.index', $household);
    }

    /**
     * Delete a household-context account and redirect back to the list.
     */
    public function destroy(
        DeleteEconomicAccountRequest $request,
        Household $household,
        EconomicAccount $account,
        DeleteEconomicAccount $action,
    ): RedirectResponse {
        $action->execute($account, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.account_deleted')]);

        return to_route('households.economy.accounts.index', $household);
    }

    /**
     * Build the economic account data and the target household for the create action.
     *
     * @param  array<string, mixed>  $validated  The validated account payload.
     * @return array{0: EconomicAccountData, 1: Household|null} The normalized data and household scope.
     */
    private function accountData(array $validated, Household $household): array
    {
        if ($this->wantsCommon($validated)) {
            $validated['household_id'] = $household->id;

            return [EconomicAccountData::fromArray($validated), $household];
        }

        $validated['household_id'] = null;

        return [EconomicAccountData::fromArray($validated), null];
    }

    /**
     * Determine whether the payload requests a household common account.
     *
     * @param  array<string, mixed>  $validated  The validated account payload.
     * @return bool True when the account should be common.
     */
    private function wantsCommon(array $validated): bool
    {
        return in_array($validated['scope'] ?? null, ['common', 'household'], true)
            || filter_var($validated['is_household_common'] ?? false, FILTER_VALIDATE_BOOL)
            || (isset($validated['household_id']) && is_string($validated['household_id']) && $validated['household_id'] !== '');
    }

    /**
     * Determine whether the payload explicitly requests a personal account.
     *
     * @param  array<string, mixed>  $validated  The validated account payload.
     * @return bool True when the account should be personal.
     */
    private function wantsPersonal(array $validated): bool
    {
        return ($validated['scope'] ?? null) === 'personal';
    }

    /**
     * Resolve the active payment methods available to the user.
     *
     * @return array<int, array<string, mixed>> The serialized payment methods.
     */
    private function availablePaymentMethods(User $user, Request $request): array
    {
        return PaymentMethodResource::collection(
            PaymentMethod::query()
                ->visibleTo($user->id)
                ->active()
                ->withCount('accounts')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
        )->resolve($request);
    }

    /**
     * Resolve the crypto assets that can back a crypto account.
     *
     * @return array<int, array<string, mixed>> The serialized active crypto assets.
     */
    private function cryptoAssets(): array
    {
        return CryptoAsset::query()->active()->orderBy('symbol')->get()
            ->map(fn (CryptoAsset $asset): array => [
                'id' => $asset->id,
                'symbol' => $asset->symbol,
                'name' => $asset->name,
                'decimal_places' => $asset->decimal_places,
            ])
            ->all();
    }
}
