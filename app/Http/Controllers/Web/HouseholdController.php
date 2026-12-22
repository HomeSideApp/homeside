<?php

namespace App\Http\Controllers\Web;

use App\Actions\Economy\GetAccountBalances;
use App\Actions\Economy\GetHouseholdEconomyOverview;
use App\Actions\Economy\GetHouseholdsComparison;
use App\Actions\Economy\GetPersonalEconomyOverview;
use App\Actions\Economy\ListEconomicImports;
use App\Actions\Economy\ListEconomicTransactions;
use App\Actions\Households\AcceptHouseholdInvitation;
use App\Actions\Households\AcceptInvitation;
use App\Actions\Households\CancelInvitation;
use App\Actions\Households\CreateHousehold;
use App\Actions\Households\CreateHouseholdInviteLink;
use App\Actions\Households\DeleteHousehold;
use App\Actions\Households\GetHousehold;
use App\Actions\Households\GetHouseholdDashboard;
use App\Actions\Households\GetHouseholdIndex;
use App\Actions\Households\GetHouseholdSettings;
use App\Actions\Households\InviteHouseholdMembers;
use App\Actions\Households\InviteMember;
use App\Actions\Households\LeaveHousehold;
use App\Actions\Households\ListHouseholds;
use App\Actions\Households\ListPendingInvitations;
use App\Actions\Households\RemoveMember;
use App\Actions\Households\ResendHouseholdInvitation;
use App\Actions\Households\RevokeHouseholdInviteLink;
use App\Actions\Households\SwitchActiveHousehold;
use App\Actions\Households\UpdateHouseholdSettings;
use App\Actions\ShoppingLists\ListShoppingLists;
use App\Data\Households\CreateHouseholdData;
use App\Data\Households\CreateInviteLinkData;
use App\Data\Households\InviteMemberData;
use App\Data\Households\UpdateHouseholdSettingsData;
use App\Enums\EconomicImportStatus;
use App\Enums\HouseholdModule;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateHouseholdInviteLinkRequest;
use App\Http\Requests\DeleteHouseholdRequest;
use App\Http\Requests\InviteMemberRequest;
use App\Http\Requests\LeaveHouseholdRequest;
use App\Http\Requests\LinkHouseholdMemberContactRequest;
use App\Http\Requests\ManageHouseholdRequest;
use App\Http\Requests\RemoveHouseholdMemberRequest;
use App\Http\Requests\RevokeHouseholdInviteLinkRequest;
use App\Http\Requests\StoreHouseholdRequest;
use App\Http\Requests\UpdateHouseholdSettingsRequest;
use App\Http\Requests\ViewHouseholdRequest;
use App\Http\Resources\Economy\EconomicAccountResource;
use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Http\Resources\Households\HouseholdInvitationResource;
use App\Http\Resources\Households\HouseholdInviteLinkResource;
use App\Http\Resources\Households\HouseholdMemberResource;
use App\Http\Resources\Households\HouseholdResource;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\HouseholdInviteLink;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Handles household management, invitations and settings.
 */
final class HouseholdController extends Controller
{
    /**
     * The number of recent transactions shown on the dashboard.
     */
    private const RECENT_TRANSACTIONS = 6;

    /**
     * Show the household selection page with pending invitations.
     *
     * @param  ListHouseholds  $action  The action responsible for the operation.
     * @param  ListPendingInvitations  $pendingAction  The pendingAction value.
     * @return Response The HTTP response.
     */
    public function select(ListHouseholds $action, ListPendingInvitations $pendingAction, Request $request): Response
    {
        $user = $this->authenticatedUser($request);
        $households = $action->execute($user);
        $pendingInvitations = $pendingAction->execute($user);

        return Inertia::render('households/Select', [
            'households' => HouseholdResource::collection($households)->resolve(),
            'pendingInvitations' => HouseholdInvitationResource::collection($pendingInvitations)->resolve(),
        ]);
    }

    /**
     * List the user's households.
     *
     * @param  GetHouseholdIndex  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function index(GetHouseholdIndex $action, Request $request): Response
    {
        $households = $action->execute($this->authenticatedUser($request));

        return Inertia::render('households/Index', [
            'households' => HouseholdResource::collection($households)->resolve($request),
        ]);
    }

    /**
     * Show the household creation form.
     *
     * @return Response The HTTP response.
     */
    public function create(): Response
    {
        $modulesConfig = $this->modulesConfig();
        $predefinedTags = $this->predefinedTags();

        $modules = collect($modulesConfig)->map(fn (array $config, string $key): array => [
            'module' => $key,
            'label' => $config['label'],
            'description' => $config['description'],
            'icon' => $config['icon'],
            'enabled' => true,
        ])->values()->all();

        $availableTags = collect($predefinedTags)->map(fn (string $slug, string $name): array => [
            'id' => Str::slug($name),
            'name' => $name,
            'slug' => $slug,
            'type' => 'predefined',
        ])->values()->all();

        return Inertia::render('households/Create', [
            'modules' => $modules,
            'tags' => [],
            'available_tags' => $availableTags,
        ]);
    }

    /**
     * Show the unified dashboard for the active household, or the personal one without a household.
     *
     * The dashboard lives at a single URL: the active household is resolved server-side instead of
     * being encoded in the path, so switching household no longer means switching dashboards.
     *
     * @param  GetHouseholdDashboard  $dashboard  The dashboard summary action.
     * @param  GetHouseholdEconomyOverview  $householdEconomy  The household economy overview action.
     * @param  GetPersonalEconomyOverview  $personalEconomy  The personal economy overview action.
     * @return Response The HTTP response.
     */
    public function redirectToActive(
        Request $request,
        GetHouseholdDashboard $dashboard,
        GetHouseholdEconomyOverview $householdEconomy,
        GetPersonalEconomyOverview $personalEconomy,
    ): RedirectResponse|Response {
        $user = $this->authenticatedUser($request);

        if (! $user->households_enabled) {
            return $this->renderPersonalDashboard($user, $personalEconomy);
        }

        $household = $user->active_household_id
            ? $user->households()->find($user->active_household_id)
            : null;

        if (! $household) {
            if ($user->active_household_id) {
                $user->update(['active_household_id' => null]);
            }

            // A user with households but no active one still has to pick where to stand.
            if ($user->households()->exists()) {
                return redirect()->route('households.select');
            }

            return $this->renderPersonalDashboard($user, $personalEconomy);
        }

        return $this->renderHouseholdDashboard($household, $user, $dashboard, $householdEconomy, $personalEconomy);
    }

    /**
     * Render the dashboard without a household context.
     *
     * @param  User  $user  The authenticated user the personal dashboard belongs to.
     * @param  GetPersonalEconomyOverview  $personalEconomy  The personal economy overview action.
     * @return Response The Inertia personal dashboard response.
     */
    private function renderPersonalDashboard(User $user, GetPersonalEconomyOverview $personalEconomy): Response
    {
        $permissions = $user->getPermissionRouteNames();
        $canViewPersonalEconomy = $permissions->contains('economy.me.index');
        $canViewPersonalLists = $permissions->contains('households.lists.index');
        $canViewPersonalRecipes = $permissions->contains('recipes.index');

        $props = [
            'dashboard' => null,
            'household' => null,
            'can' => [
                'householdEconomy' => false,
                'personalEconomy' => $canViewPersonalEconomy,
                'createHouseholdExpense' => false,
                'importHouseholdTicket' => false,
                'createPersonalExpense' => $permissions->contains('economy.me.store'),
                'importPersonalTicket' => $permissions->contains('economy.me.create'),
                'accounts' => $permissions->contains('economy.me.accounts.index'),
                'lists' => $canViewPersonalLists,
                'recipes' => $canViewPersonalRecipes,
                'contacts' => $permissions->contains('contacts.view'),
            ],
        ];

        if ($canViewPersonalLists) {
            $props['personalLists'] = Inertia::defer(
                fn (): array => $this->personalListsPayload($user),
                'lists',
            );
            $props['shoppingToday'] = Inertia::defer(
                fn (): array => $this->shoppingTodayPayload($user)
            );
        }

        $props['onboarding'] = Inertia::defer(
            fn (): array => $this->onboardingPayload($user, null, $canViewPersonalLists, $canViewPersonalRecipes)
        );
        $props['recipeOfDay'] = Inertia::defer(
            fn (): ?array => $this->recipeOfDayPayload($user, null, $canViewPersonalRecipes)
        );

        if ($canViewPersonalEconomy) {
            $props['personalEconomy'] = Inertia::defer(
                fn (): array => $personalEconomy->execute($user)
            );
            $props['householdComparison'] = Inertia::defer(
                fn (): array => (new GetHouseholdsComparison)->execute($user)
            );
            $props['personalAccounts'] = Inertia::defer(
                fn (): array => $this->personalAccountsPayload($user)
            );
            $props['recentTransactions'] = Inertia::defer(
                fn (): array => $this->recentTransactionsPayload($user)
            );
            $props['pendingImports'] = Inertia::defer(fn (): array => [
                'personal' => $this->pendingImportsCount($user),
                'household' => 0,
                'failed_personal' => $this->failedImportsCount($user),
                'failed_household' => 0,
            ]);
        }

        return Inertia::render('households/Dashboard', $props);
    }

    /** @return array{pending_items_count: int, active_lists_count: int} */
    private function personalListsPayload(User $user): array
    {
        $lists = ShoppingList::query()->whereNull('household_id')->where('created_by', $user->id);

        return [
            'pending_items_count' => ListItem::query()->whereIn('list_id', (clone $lists)->select('id'))
                ->where('is_checked', false)->count(),
            'active_lists_count' => $lists->count(),
        ];
    }

    /**
     * Build the account balances payload shown on the dashboard.
     *
     * @param  User  $user  The user whose accounts are summarized.
     * @return array{total_minor: int, accounts: list<array<string, mixed>>} The account balances and their total.
     */
    private function personalAccountsPayload(User $user): array
    {
        $accounts = EconomicAccount::query()
            ->ownedBy($user->id)
            ->active()
            ->with('paymentMethods')
            ->orderBy('name')
            ->get();

        $balances = (new GetAccountBalances)->execute($user, $accounts);
        $included = $accounts->filter(fn (EconomicAccount $account): bool => $account->include_in_totals);

        return [
            'total_minor' => (int) $included->sum(fn (EconomicAccount $account): int => $balances[$account->id] ?? 0),
            'accounts' => $accounts
                ->map(fn (EconomicAccount $account): array => (new EconomicAccountResource($account))
                    ->additional(['balance_minor' => $balances[$account->id] ?? 0])
                    ->resolve())
                ->values()
                ->all(),
        ];
    }

    /**
     * Build the derived onboarding checklist and empty-dashboard state from real household data.
     *
     * @return array{is_empty: bool, completed: int, steps: array{product: bool, recipe: bool, member: bool}, members_count: int, recipes_count: int}
     */
    private function onboardingPayload(User $user, ?Household $household, bool $canViewLists, bool $canViewRecipes): array
    {
        $accessibleListIds = $canViewLists
            ? (new ListShoppingLists)->execute($user)->pluck('id')
            : collect();

        $hasProduct = $accessibleListIds->isNotEmpty()
            && ListItem::query()->whereIn('list_id', $accessibleListIds)->exists();

        $hasRecipe = $canViewRecipes && $this->userHasRecipe($user, $household);
        $membersCount = $household?->users()->count() ?? 0;
        $hasMember = $household !== null && $membersCount > 1;

        $householdHasActivity = false;
        if ($household !== null) {
            $householdListIds = $household->lists()->pluck('id');
            $householdHasProduct = $householdListIds->isNotEmpty()
                && ListItem::query()->whereIn('list_id', $householdListIds)->exists();
            $householdHasRecipe = $household->recipes()->exists();
            $householdHasTransactions = EconomicTransaction::query()
                ->where('household_id', $household->id)
                ->exists();

            $householdHasActivity = $householdHasProduct
                || $householdHasRecipe
                || $householdHasTransactions
                || $hasMember;
        }

        $recipesCount = $household !== null
            ? ($canViewRecipes ? $household->recipes()->count() : 0)
            : ($canViewRecipes ? Recipe::query()->visibleTo($user)->count() : 0);

        $steps = [
            'product' => $hasProduct,
            'recipe' => $hasRecipe,
            'member' => $hasMember,
        ];

        return [
            'is_empty' => $household !== null && ! $householdHasActivity,
            'completed' => count(array_filter($steps)),
            'steps' => $steps,
            'members_count' => $membersCount,
            'recipes_count' => (int) $recipesCount,
        ];
    }

    /**
     * Determine whether the user already has a recipe of their own or shared with the household.
     */
    private function userHasRecipe(User $user, ?Household $household): bool
    {
        return Recipe::query()
            ->where(function ($query) use ($user, $household): void {
                $query->where('owner_id', $user->id)
                    ->orWhere('created_by', $user->id);

                if ($household !== null) {
                    $query->orWhereHas('households', fn ($householdQuery) => $householdQuery->where('households.id', $household->id));
                }
            })
            ->exists();
    }

    /**
     * Pick the recipe of the day deterministically, seeded by the current date.
     *
     * @return array{id: string, name: string, description: string|null, cover_image_url: string|null, total_time_seconds: int|null, servings: int|null}|null
     */
    private function recipeOfDayPayload(User $user, ?Household $household, bool $canViewRecipes): ?array
    {
        if (! $canViewRecipes) {
            return null;
        }

        $recipes = $household !== null
            ? $household->recipes()->orderBy('recipes.id')->get()
            : Recipe::query()
                ->where(fn ($query) => $query->where('owner_id', $user->id)->orWhere('created_by', $user->id))
                ->orderBy('id')
                ->get();

        if ($recipes->isEmpty()) {
            return null;
        }

        $index = crc32(now()->toDateString()) % $recipes->count();
        $recipe = $recipes->values()->get($index);

        if (! $recipe instanceof Recipe) {
            return null;
        }

        return [
            'id' => $recipe->id,
            'name' => $recipe->name,
            'description' => $recipe->description,
            'cover_image_url' => ! empty($recipe->cover_image_path)
                ? route('images.show', ['type' => 'recipe', 'uuid' => $recipe->id])
                : null,
            'total_time_seconds' => $recipe->total_time_seconds,
            'servings' => $recipe->servings,
        ];
    }

    /**
     * Build the short pending-items list shown in the dashboard shopping section.
     *
     * @return array{items: list<array{id: string, name: string, quantity: float, unit: string|null, category: string|null, list_id: string}>, total: int}
     */
    private function shoppingTodayPayload(User $user): array
    {
        $lists = (new ListShoppingLists)->execute($user);
        $listIds = $lists->pluck('id');

        $items = $listIds->isEmpty()
            ? collect()
            : ListItem::query()
                ->whereIn('list_id', $listIds)
                ->where('is_checked', false)
                ->with(['product', 'category'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

        return [
            'items' => array_values($items
                ->map(fn (ListItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->custom_name ?: ($item->product->name ?? ''),
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'category' => $item->category?->name,
                    'list_id' => $item->list_id,
                ])
                ->all()),
            'total' => (int) $lists->sum('pending_items_count'),
        ];
    }

    /**
     * Build the most recent visible transactions payload shown on the dashboard.
     *
     * @param  User  $user  The user whose recent movements are listed.
     * @return array{items: list<array<string, mixed>>, total: int} The recent transactions and their overall count.
     */
    private function recentTransactionsPayload(User $user): array
    {
        $recent = (new ListEconomicTransactions)->executePersonal($user, ['perPage' => self::RECENT_TRANSACTIONS]);

        return [
            'items' => EconomicTransactionResource::collection($recent->getCollection())->resolve(),
            'total' => $recent->total(),
        ];
    }

    /**
     * Resolve the count of imports that are waiting for the AI analysis or the user review.
     *
     * @param  User  $user  The user whose imports are counted.
     * @param  Household|null  $household  The household scope, or null for the private scope.
     * @return int The number of in-progress imports.
     */
    private function pendingImportsCount(User $user, ?Household $household = null): int
    {
        return (new ListEconomicImports)->countByStatuses($user, [
            EconomicImportStatus::Pending,
            EconomicImportStatus::Processing,
            EconomicImportStatus::ReadyForReview,
        ], $household);
    }

    /**
     * Resolve the count of imports whose analysis ended in a terminal failure.
     *
     * `Failed` no es el único final posible: `OcrEmpty`, `AiUnavailable` y
     * `ConsentRequired` también dejan la importación parada y también necesitan que
     * la persona la vea en el panel.
     *
     * @param  User  $user  The user whose imports are counted.
     * @param  Household|null  $household  The household scope, or null for the private scope.
     * @return int The number of failed imports.
     */
    private function failedImportsCount(User $user, ?Household $household = null): int
    {
        return (new ListEconomicImports)->countFailed($user, $household);
    }

    /**
     * Render the dashboard for a concrete household.
     *
     * @param  Household  $household  The household to summarize.
     * @param  User  $user  The authenticated user viewing the dashboard.
     * @param  GetHouseholdDashboard  $action  The dashboard summary action.
     * @param  GetHouseholdEconomyOverview  $householdEconomy  The household economy overview action.
     * @param  GetPersonalEconomyOverview  $personalEconomy  The cross-household personal economy overview action.
     * @return Response The Inertia household dashboard response.
     */
    private function renderHouseholdDashboard(
        Household $household,
        User $user,
        GetHouseholdDashboard $action,
        GetHouseholdEconomyOverview $householdEconomy,
        GetPersonalEconomyOverview $personalEconomy,
    ): Response {
        $permissions = $user->getPermissionRouteNames();
        $enabledModules = $household->modules()
            ->where('enabled', true)
            ->pluck('module')
            ->all();
        $economyModuleEnabled = in_array(HouseholdModule::Economy->value, $enabledModules, true);
        $shoppingListsModuleEnabled = in_array(HouseholdModule::ShoppingLists->value, $enabledModules, true);
        $recipesModuleEnabled = in_array(HouseholdModule::Recipes->value, $enabledModules, true);
        $access = app(HouseholdAccess::class);
        $canViewHouseholdEconomy = $access->allows($user, $household, 'economy');
        $canViewPersonalEconomy = $permissions->contains('economy.me.index');
        $canViewLists = $access->allows($user, $household, 'shopping_lists');
        $canViewRecipes = $access->allows($user, $household, 'recipes');

        $props = [
            'dashboard' => Inertia::defer(
                fn (): array => $action->execute($household, $user)
            ),
            'household' => $household,
            'can' => [
                'householdEconomy' => $canViewHouseholdEconomy,
                'personalEconomy' => $canViewPersonalEconomy,
                'createHouseholdExpense' => $access->allows($user, $household, 'economy', true),
                'importHouseholdTicket' => $access->allows($user, $household, 'economy', true),
                'createPersonalExpense' => $permissions->contains('economy.me.store'),
                'importPersonalTicket' => $permissions->contains('economy.me.create'),
                'accounts' => $permissions->contains('economy.me.accounts.index'),
                'lists' => $canViewLists,
                'recipes' => $canViewRecipes,
                'contacts' => $access->allows($user, $household, 'contacts'),
            ],
        ];

        $props['onboarding'] = Inertia::defer(
            fn (): array => $this->onboardingPayload($user, $household, $canViewLists, $canViewRecipes)
        );
        $props['recipeOfDay'] = Inertia::defer(
            fn (): ?array => $this->recipeOfDayPayload($user, $household, $canViewRecipes)
        );

        if ($canViewLists) {
            $props['shoppingToday'] = Inertia::defer(
                fn (): array => $this->shoppingTodayPayload($user)
            );
        }

        if ($canViewHouseholdEconomy) {
            $props['householdEconomy'] = Inertia::defer(
                fn (): array => $householdEconomy->execute($household, $user)
            );
        }

        if ($canViewPersonalEconomy) {
            $props['personalEconomy'] = Inertia::defer(
                fn (): array => $personalEconomy->execute($user)
            );
            $props['householdComparison'] = Inertia::defer(
                fn (): array => (new GetHouseholdsComparison)->execute($user)
            );
            $props['personalAccounts'] = Inertia::defer(
                fn (): array => $this->personalAccountsPayload($user)
            );
            $props['recentTransactions'] = Inertia::defer(
                fn (): array => $this->recentTransactionsPayload($user)
            );
            $props['pendingImports'] = Inertia::defer(fn (): array => [
                'personal' => $this->pendingImportsCount($user),
                'household' => $canViewHouseholdEconomy
                    ? $this->pendingImportsCount($user, $household)
                    : 0,
                'failed_personal' => $this->failedImportsCount($user),
                'failed_household' => $canViewHouseholdEconomy
                    ? $this->failedImportsCount($user, $household)
                    : 0,
            ]);
        }

        return Inertia::render('households/Dashboard', $props);
    }

    /**
     * Create a household and optionally apply its settings.
     *
     * @param  StoreHouseholdRequest  $request  The incoming HTTP request.
     * @param  CreateHousehold  $action  The action responsible for the operation.
     * @param  UpdateHouseholdSettings  $settingsAction  The settingsAction value.
     * @param  GetHouseholdSettings  $getSettings  The getSettings value.
     * @return Response The HTTP response.
     */
    public function store(StoreHouseholdRequest $request, CreateHousehold $action, UpdateHouseholdSettings $settingsAction, GetHouseholdSettings $getSettings, InviteHouseholdMembers $inviteAction): Response
    {
        $validated = $request->validated();
        $user = $this->authenticatedUser($request);

        // 1. Create the household with basic fields
        $householdData = CreateHouseholdData::fromArray($validated);
        $household = $action->execute($householdData, $user);

        // 2. Apply settings (image, modules, tags, icon, default split) if provided
        $hasSettings = $request->hasFile('image')
            || $request->has('modules')
            || $request->has('tags')
            || $request->has('default_split_type')
            || $request->has('icon');
        $warnings = [];

        if ($hasSettings) {
            $settingsData = new UpdateHouseholdSettingsData(
                name: $validated['name'],
                description: $validated['description'] ?? null,
                color: $validated['color'] ?? null,
                icon: $validated['icon'] ?? null,
                image: $request->file('image'),
                removeImage: (bool) ($validated['remove_image'] ?? false),
                modules: $validated['modules'] ?? null,
                tags: $validated['tags'] ?? null,
                defaultSplitType: $validated['default_split_type'] ?? null,
            );

            $result = $settingsAction->execute($household, $settingsData);
            $warnings = $result['warnings'];
        }

        // 3. Send the optional invitations, warning on the emails that cannot be invited
        $inviteWarnings = $inviteAction->execute($validated['invites'] ?? [], $household, $user);
        if ($inviteWarnings !== []) {
            $warnings = [...$warnings, ...$inviteWarnings];
            Inertia::flash('warnings', $warnings);
        }

        // 4. Render Wizard step 2 (AI configuration) with full household data
        $settings = $getSettings->execute($household);

        return $this->renderWizard($household, $settings, $warnings);
    }

    /**
     * Render the Wizard step 2 page with providers data.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<int, array<string, mixed>>  $warnings
     */
    private function renderWizard(Household $household, array $settings, array $warnings = []): Response
    {
        $providers = $household->aiProviders()->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'type' => $p->type,
            'base_url' => $p->base_url,
            'model' => $p->model,
            'module' => $p->module,
            'modules' => $p->assignedModules(),
            'default_modules' => $p->defaultModules(),
            'module_label' => $p->module,
            'enabled' => $p->enabled,
            'is_default' => $p->is_default,
            'configuration' => $p->configuration,
        ]);

        return Inertia::render('households/Wizard', [
            'household' => $settings['household'],
            'modules' => $settings['modules'],
            'tags' => $settings['tags'],
            'available_tags' => $settings['available_tags'],
            'providers' => $providers,
            'warnings' => $warnings,
        ]);
    }

    /**
     * Show a household's detail page.
     *
     * @param  Household  $household  The household model instance.
     * @param  GetHousehold  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function show(Household $household, GetHousehold $action, ViewHouseholdRequest $request): Response
    {

        $householdData = $action->execute($household);

        return Inertia::render('households/Show', [
            'household' => [
                'id' => $householdData->id,
                'name' => $householdData->name,
                'invite_code' => $householdData->invite_code,
                'created_by' => $householdData->created_by,
                'members' => HouseholdMemberResource::collection($householdData->members)->resolve(),
                'pending_invitations' => HouseholdInvitationResource::collection($householdData->pendingInvitations)->resolve(),
            ],
        ]);
    }

    /**
     * Delete a household.
     *
     * @param  Household  $household  The household model instance.
     * @param  DeleteHousehold  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function destroy(Household $household, DeleteHousehold $action, DeleteHouseholdRequest $request): RedirectResponse
    {
        $action->execute($household);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hogar eliminado correctamente.']);

        return to_route('households.index');
    }

    /**
     * Invite a member to the household.
     *
     * @param  InviteMemberRequest  $request  The incoming HTTP request.
     * @param  Household  $household  The household model instance.
     * @param  InviteMember  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function invite(InviteMemberRequest $request, Household $household, InviteMember $action): RedirectResponse
    {
        $data = InviteMemberData::fromArray($request->validated());
        $action->execute($data, $household, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.invitation_sent')]);

        return back();
    }

    /**
     * Accept a household invitation by token.
     *
     * @param  string  $token  The invitation token.
     * @param  AcceptInvitation  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function acceptInvitation(string $token, AcceptInvitation $action, Request $request): RedirectResponse
    {
        $action->execute($token, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Te has unido al hogar correctamente.']);

        return to_route('households.index');
    }

    /**
     * Accept a pending household invitation from the invitations list.
     *
     * @param  HouseholdInvitation  $invitation  The household invitation model instance.
     * @param  AcceptHouseholdInvitation  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function acceptFromList(HouseholdInvitation $invitation, AcceptHouseholdInvitation $action, Request $request): RedirectResponse
    {
        $action->execute($invitation, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Te has unido al hogar correctamente.']);

        return to_route('dashboard');
    }

    /**
     * Cancel a household invitation.
     *
     * @param  HouseholdInvitation  $invitation  The household invitation model instance.
     * @param  CancelInvitation  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function cancelInvitation(HouseholdInvitation $invitation, CancelInvitation $action, Request $request): RedirectResponse
    {
        $action->execute($invitation, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.invitation_cancelled')]);

        return back();
    }

    /**
     * Leave the given household.
     *
     * @param  LeaveHouseholdRequest  $request  The incoming HTTP request.
     * @param  Household  $household  The household to leave.
     * @param  LeaveHousehold  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function leave(LeaveHouseholdRequest $request, Household $household, LeaveHousehold $action): RedirectResponse
    {
        try {
            $action->execute($household, $this->authenticatedUser($request));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Has abandonado el hogar correctamente.']);

        return to_route('households.index');
    }

    /**
     * Resend a pending or expired household invitation.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @param  Household  $household  The household the invitation belongs to.
     * @param  HouseholdInvitation  $invitation  The invitation to resend.
     * @param  ResendHouseholdInvitation  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function resendInvitation(Request $request, Household $household, HouseholdInvitation $invitation, ResendHouseholdInvitation $action): RedirectResponse
    {
        abort_unless($invitation->household_id === $household->id, 404);

        try {
            $action->execute($invitation, $this->authenticatedUser($request));
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 409) {
                return back()->withErrors(['invitation' => $exception->getMessage()]);
            }

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.toast.invitation_sent')]);

        return back();
    }

    /**
     * Switch the user's active household.
     *
     * @param  Household  $household  The household model instance.
     * @param  SwitchActiveHousehold  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function switchActive(Household $household, SwitchActiveHousehold $action, Request $request): RedirectResponse
    {
        $action->execute($household, $this->authenticatedUser($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hogar activo cambiado.']);

        return to_route('dashboard');
    }

    /**
     * Remove a member from the household.
     *
     * @param  Household  $household  The household model instance.
     * @param  HouseholdMember  $member  The household member model instance.
     * @param  RemoveMember  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function removeMember(Household $household, HouseholdMember $member, RemoveMember $action, RemoveHouseholdMemberRequest $request): RedirectResponse
    {
        $action->execute($household, $member);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Miembro eliminado del hogar.']);

        return back();
    }

    /**
     * Link or unlink a household member with one of the viewer's contacts.
     *
     * @param  Household  $household  The household model instance.
     * @param  HouseholdMember  $member  The household member model instance.
     * @return RedirectResponse The HTTP response.
     */
    public function linkMemberContact(LinkHouseholdMemberContactRequest $request, Household $household, HouseholdMember $member): RedirectResponse
    {

        $user = $this->authenticatedUser($request);

        $validated = $request->validated();

        $member->update(['contact_id' => $validated['contact_id'] ?? null]);

        return back();
    }

    /**
     * Create a reusable invite link for the household.
     *
     * @param  CreateHouseholdInviteLinkRequest  $request  The incoming HTTP request.
     * @param  Household  $household  The household model instance.
     * @param  CreateHouseholdInviteLink  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function storeInviteLink(CreateHouseholdInviteLinkRequest $request, Household $household, CreateHouseholdInviteLink $action): RedirectResponse
    {

        $action->execute(CreateInviteLinkData::fromArray($request->validated()), $household, $request->user());

        return back();
    }

    /**
     * Revoke a reusable invite link of the household.
     *
     * @param  Household  $household  The household model instance.
     * @param  HouseholdInviteLink  $link  The invite link to revoke.
     * @param  RevokeHouseholdInviteLink  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function destroyInviteLink(Household $household, HouseholdInviteLink $link, RevokeHouseholdInviteLink $action, RevokeHouseholdInviteLinkRequest $request): RedirectResponse
    {

        $action->execute($link);

        return back();
    }

    /**
     * Show the household settings editing page.
     *
     * @param  Household  $household  The household model instance.
     * @param  GetHouseholdSettings  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function editSettings(Household $household, GetHouseholdSettings $action, GetHousehold $householdAction, ViewHouseholdRequest $request): Response
    {
        $settings = $action->execute($household);
        $details = $householdAction->execute($household);
        $user = $this->authenticatedUser($request);
        $access = app(HouseholdAccess::class);
        $membership = $access->membership($user, $household);

        $invitations = $household->invitations()
            ->where('status', '!=', InvitationStatus::Cancelled->value)
            ->with(['household', 'inviter'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('households/settings/Edit', array_merge($settings, [
            'household' => array_merge($settings['household'], [
                'invite_code' => $details->invite_code,
                'owner_id' => $details->owner_id,
                'members' => HouseholdMemberResource::collection($details->members)->resolve(),
                'pending_invitations' => HouseholdInvitationResource::collection($details->pendingInvitations)->resolve(),
            ]),
            'can_manage' => $access->manages($user, $household),
            'role' => $membership?->role->value ?? 'member',
            'invitations' => HouseholdInvitationResource::collection($invitations)->resolve(),
            'invite_links' => HouseholdInviteLinkResource::collection(
                $household->inviteLinks()->orderByDesc('created_at')->get()
            )->resolve(),
        ]));
    }

    /**
     * Update the household settings.
     *
     * @param  UpdateHouseholdSettingsRequest  $request  The incoming HTTP request.
     * @param  Household  $household  The household model instance.
     * @param  UpdateHouseholdSettings  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function updateSettings(UpdateHouseholdSettingsRequest $request, Household $household, UpdateHouseholdSettings $action): RedirectResponse
    {
        if ($request->boolean('regenerate_invite_code')) {
            $household->update(['invite_code' => $household->generateInviteCode()]);

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Código de invitación regenerado.']);

            return back();
        }

        $validated = $request->validated();

        $data = new UpdateHouseholdSettingsData(
            name: $validated['name'],
            description: $validated['description'] ?? null,
            color: $validated['color'] ?? null,
            icon: $validated['icon'] ?? null,
            image: $request->file('image'),
            removeImage: (bool) ($validated['remove_image'] ?? false),
            modules: $validated['modules'] ?? null,
            tags: $validated['tags'] ?? null,
            defaultSplitType: $validated['default_split_type'] ?? null,
        );

        $result = $action->execute($household, $data);

        $toastMessage = __('app.toast.household_settings_updated');
        if (! empty($result['warnings'])) {
            $warningCount = count($result['warnings']);
            $toastMessage .= " Hay {$warningCount} advertencia(s) de módulos.";
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $toastMessage]);
        Inertia::flash('warnings', $result['warnings']);

        return to_route('households.settings.edit', $household);
    }

    /**
     * Show the household wizard page.
     *
     * @param  Household  $household  The household model instance.
     * @param  GetHouseholdSettings  $settingsAction  The settingsAction value.
     * @return Response The HTTP response.
     */
    public function wizard(Household $household, GetHouseholdSettings $settingsAction, ManageHouseholdRequest $request): Response
    {

        $settings = $settingsAction->execute($household);

        return Inertia::render('households/Wizard', [
            'household' => $settings['household'],
            'modules' => $settings['modules'],
            'tags' => $settings['tags'],
            'available_tags' => $settings['available_tags'],
        ]);
    }

    /**
     * Complete the wizard and redirect to the dashboard.
     *
     * @param  Household  $household  The household model instance.
     * @return RedirectResponse The HTTP response.
     */
    public function wizardComplete(Household $household, ManageHouseholdRequest $request): RedirectResponse
    {

        return to_route('dashboard');
    }

    /**
     * Read the household modules configuration.
     *
     * @return array<string, array{label: string, description: string, icon: string}>
     */
    private function modulesConfig(): array
    {
        return Config::array('household_modules.modules');
    }

    /**
     * Read the predefined household tags configuration.
     *
     * @return array<string, string>
     */
    private function predefinedTags(): array
    {
        return Config::array('household_modules.predefined_tags');
    }
}
