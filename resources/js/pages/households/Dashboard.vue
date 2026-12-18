<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    ChefHat,
    Home,
    Plus,
    ShoppingBasket,
    Sparkles,
    UserPlus,
    UtensilsCrossed,
    Wallet,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import DashboardActions from '@/components/dashboard/DashboardActions.vue';
import DashboardRecentTransactions from '@/components/dashboard/DashboardRecentTransactions.vue';
import DashboardStatsGrid from '@/components/dashboard/DashboardStatsGrid.vue';
import ModuleTiles from '@/components/dashboard/ModuleTiles.vue';
import QuickAccessSection from '@/components/dashboard/QuickAccessSection.vue';
import type {
    DashboardOnboarding,
    DashboardRecipeOfDay,
    DashboardShoppingToday,
    HouseholdEconomyOverview,
    PersonalEconomyOverview,
} from '@/components/dashboard/types';
import type { EconomyTransaction } from '@/components/economy/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Skeleton } from '@/components/ui/skeleton';
import { useHousehold } from '@/composables/useHousehold';
import { dashboard as dashboardRoute } from '@/routes';
import { index as personalEconomyIndex } from '@/routes/economy/me';
import { create as personalEconomyCreate } from '@/routes/economy/me';
import {
    create as householdEconomyCreate,
    index as householdEconomyIndex,
} from '@/routes/households/economy';
import { index as listsIndex } from '@/routes/lists';
import {
    cook as recipeCook,
    create as createRecipe,
    index as recipesIndex,
    show as recipeShow,
} from '@/routes/recipes';

type DashboardHousehold = {
    id: string;
    name: string;
    created_by?: string | null;
};

type DashboardData = {
    pending_items_count: number;
    household_pending_items_count?: number;
    active_lists_count: number;
    household_recipes_count: number;
    enabled_modules: string[];
};

type PersonalListsPayload = {
    pending_items_count: number;
    active_lists_count: number;
};

type DashboardCapabilities = {
    householdEconomy: boolean;
    personalEconomy: boolean;
    createHouseholdExpense: boolean;
    importHouseholdTicket: boolean;
    createPersonalExpense: boolean;
    importPersonalTicket: boolean;
    accounts: boolean;
    lists: boolean;
    recipes: boolean;
    contacts: boolean;
};

type RecentTransactionsPayload = {
    items: EconomyTransaction[];
    total: number;
};

const props = defineProps<{
    dashboard?: DashboardData | null;
    personalLists?: PersonalListsPayload;
    household: DashboardHousehold | null;
    can: DashboardCapabilities;
    householdEconomy?: HouseholdEconomyOverview;
    personalEconomy?: PersonalEconomyOverview;
    recentTransactions?: RecentTransactionsPayload;
    onboarding?: DashboardOnboarding;
    recipeOfDay?: DashboardRecipeOfDay | null;
    shoppingToday?: DashboardShoppingToday;
}>();

const { t } = useI18n();
const page = usePage();
const { householdUrl } = useHousehold();

/**
 * The personal dashboard loads its private list counts separately from the household summary.
 */
const listSummary = computed(() =>
    props.household ? props.dashboard : props.personalLists,
);
const showSkeletons = computed(
    () =>
        props.dashboard === undefined ||
        (props.can.lists &&
            !props.household &&
            props.personalLists === undefined) ||
        (props.household !== null && props.onboarding === undefined),
);
const listCounts = computed(() =>
    listSummary.value && props.can.lists
        ? {
              pendingItems: listSummary.value.pending_items_count,
              activeLists: listSummary.value.active_lists_count,
          }
        : null,
);
const householdRecipesCount = computed(() =>
    props.dashboard && props.can.recipes
        ? props.dashboard.household_recipes_count
        : null,
);
const statsRecipesCount = computed(() => {
    if (props.household) {
        return householdRecipesCount.value;
    }

    return props.can.recipes ? (props.onboarding?.recipes_count ?? null) : null;
});
const isEmptyHousehold = computed(() =>
    Boolean(props.household && props.onboarding?.is_empty),
);
const membersCount = computed(() => props.onboarding?.members_count ?? 1);
const listPendingCount = computed(() => listCounts.value?.pendingItems ?? 0);
const householdBadge = computed(() => {
    if (!props.household) {
        return '';
    }

    if (isEmptyHousehold.value) {
        return t('dashboard.header.recentlyCreatedBadge', {
            name: props.household.name,
        });
    }

    return t('dashboard.header.householdBadge', {
        name: props.household.name,
        count: membersCount.value,
    });
});
const headerDescription = computed(() => {
    if (!props.household) {
        return t('dashboard.personalPanel');
    }

    if (isEmptyHousehold.value) {
        return t('dashboard.header.emptySubtitle');
    }

    return props.recipeOfDay
        ? t('dashboard.header.subtitleWithRecipe', {
              pending: listPendingCount.value,
          })
        : t('dashboard.header.subtitle', {
              pending: listPendingCount.value,
          });
});

const showHouseholdEconomy = computed(
    () => props.can.householdEconomy && props.household !== null,
);
const showPersonalEconomy = computed(() => props.can.personalEconomy);
const showEconomy = computed(
    () => showHouseholdEconomy.value || showPersonalEconomy.value,
);
const economyTab = ref<'household' | 'personal'>(
    showHouseholdEconomy.value ? 'household' : 'personal',
);

const checkedItemIds = ref<string[]>([]);
function toggleShoppingItem(itemId: string, checked: boolean): void {
    if (checked) {
        if (!checkedItemIds.value.includes(itemId)) {
            checkedItemIds.value = [...checkedItemIds.value, itemId];
        }

        return;
    }

    checkedItemIds.value = checkedItemIds.value.filter(
        (existingId) => existingId !== itemId,
    );
}

function formatDuration(seconds: number | null | undefined): string {
    if (!seconds) {
        return '';
    }

    const minutes = Math.round(seconds / 60);

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;

        return remainingMinutes
            ? `${hours}h ${remainingMinutes}min`
            : `${hours}h`;
    }

    return `${minutes} min`;
}

const recipeOfDayMeta = computed(() => {
    if (!props.recipeOfDay) {
        return '';
    }

    const parts: string[] = [];
    const time = formatDuration(props.recipeOfDay.total_time_seconds);

    if (time) {
        parts.push(time);
    }

    if (props.recipeOfDay.servings) {
        parts.push(
            t('dashboard.recipeToday.servings', {
                count: props.recipeOfDay.servings,
            }),
        );
    }

    return parts.join(' · ');
});

const householdSettingsUrl = computed(() =>
    props.household ? householdUrl('/settings/edit') : null,
);
const isCreator = computed(
    () =>
        props.household?.created_by !== undefined &&
        String(props.household.created_by) === String(page.props.auth.user.id),
);
const userInitial = computed(() =>
    String(page.props.auth.user.name ?? '')
        .charAt(0)
        .toUpperCase(),
);
const onboardingSteps = computed(() => [
    {
        key: 'product',
        done: Boolean(props.onboarding?.steps.product),
        title: t('dashboard.empty.steps.productTitle'),
        description: t('dashboard.empty.steps.productDescription'),
        action: t('dashboard.empty.steps.productAction'),
        href: listsIndex.url(),
        permission: 'households.lists.index',
    },
    {
        key: 'recipe',
        done: Boolean(props.onboarding?.steps.recipe),
        title: t('dashboard.empty.steps.recipeTitle'),
        description: t('dashboard.empty.steps.recipeDescription'),
        action: t('dashboard.empty.steps.recipeAction'),
        href: createRecipe.url(),
        permission: 'recipes.create',
    },
    {
        key: 'member',
        done: Boolean(props.onboarding?.steps.member),
        title: t('dashboard.empty.steps.memberTitle'),
        description: t('dashboard.empty.steps.memberDescription'),
        action: t('dashboard.empty.steps.memberAction'),
        href: householdSettingsUrl.value ?? listsIndex.url(),
        permission: 'households.edit',
    },
]);
const expenseCreateHref = computed(() => {
    if (props.can.createHouseholdExpense && props.household) {
        return householdEconomyCreate.url(props.household.id);
    }

    if (props.can.createPersonalExpense) {
        return personalEconomyCreate.url();
    }

    return null;
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: props.household
            ? [
                  { title: 'nav.households', href: '/households' },
                  { title: props.household.name, href: householdUrl('') },
              ]
            : [{ title: 'nav.dashboard', href: dashboardRoute() }],
    });
});
</script>

<template>
    <Head
        :title="
            household ? `Dashboard — ${household.name}` : t('sidebar.dashboard')
        "
    />

    <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
        <header
            class="flex flex-col gap-4 border-b border-border pb-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex min-w-0 items-center gap-4">
                <div
                    class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                >
                    <Home class="size-6" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1
                            class="truncate font-headline text-headline-lg text-foreground"
                        >
                            {{
                                t('dashboard.greeting', {
                                    name: String(page.props.auth.user.name),
                                })
                            }}
                        </h1>
                        <Badge
                            v-if="household"
                            variant="secondary"
                            class="shrink-0 gap-1.5 bg-accent text-accent-foreground"
                        >
                            {{ householdBadge }}
                        </Badge>
                    </div>
                    <p
                        class="font-body text-body-sm text-pretty text-muted-foreground"
                    >
                        {{ headerDescription }}
                    </p>
                </div>
            </div>

            <DashboardActions
                :can-create-expense="
                    can.createPersonalExpense || can.createHouseholdExpense
                "
                :can-import-ticket="
                    can.importPersonalTicket || can.importHouseholdTicket
                "
            />
        </header>

        <template v-if="showSkeletons">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Skeleton v-for="i in 4" :key="i" class="h-28 w-full" />
            </div>
        </template>

        <template v-else-if="isEmptyHousehold">
            <Card class="gap-5 p-6">
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-4">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                        >
                            <Sparkles class="size-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2
                                class="font-title text-title-md text-balance text-foreground"
                            >
                                {{ t('dashboard.empty.welcomeTitle') }}
                            </h2>
                            <p
                                class="mt-1 font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{ t('dashboard.empty.welcomeDescription') }}
                            </p>
                        </div>
                    </div>
                    <Badge
                        variant="secondary"
                        class="shrink-0 font-caption text-caption tabular-nums"
                    >
                        {{
                            t('dashboard.empty.progress', {
                                done: onboarding?.completed ?? 0,
                                total: 3,
                            })
                        }}
                    </Badge>
                </div>

                <div class="grid items-stretch gap-4 md:grid-cols-3">
                    <div
                        v-for="step in onboardingSteps"
                        :key="step.key"
                        class="flex flex-col justify-between gap-3 rounded-md border border-border bg-background p-4"
                    >
                        <label class="flex items-start gap-3">
                            <Checkbox
                                :model-value="step.done"
                                disabled
                                class="mt-0.5"
                            />
                            <div class="min-w-0">
                                <p
                                    class="font-label text-label-md"
                                    :class="
                                        step.done
                                            ? 'text-muted-foreground line-through'
                                            : 'text-foreground'
                                    "
                                >
                                    {{ step.title }}
                                </p>
                                <p
                                    class="mt-0.5 font-caption text-caption text-pretty text-muted-foreground"
                                >
                                    {{ step.description }}
                                </p>
                            </div>
                        </label>
                        <Link
                            v-can="step.permission"
                            :href="step.href"
                            class="inline-flex items-center gap-1.5 self-start font-caption text-caption text-primary hover:underline"
                        >
                            <span>{{ step.action }}</span>
                            <ArrowRight class="size-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </Card>

            <div class="grid grid-cols-12 items-start gap-6">
                <div class="col-span-12 flex flex-col gap-6 lg:col-span-7">
                    <section
                        v-if="can.lists"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div
                            class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('dashboard.shoppingToday.title') }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{ t('dashboard.empty.shopping.subtitle') }}
                                </p>
                            </div>
                            <Link
                                :href="listsIndex.url()"
                                class="inline-flex shrink-0 items-center gap-1 font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('dashboard.empty.shopping.openLists') }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>

                        <div
                            v-if="shoppingToday === undefined"
                            class="flex flex-col gap-2"
                        >
                            <Skeleton
                                v-for="i in 3"
                                :key="i"
                                class="h-9 w-full"
                            />
                        </div>
                        <ul
                            v-else-if="shoppingToday.items.length"
                            class="flex flex-col divide-y divide-border"
                        >
                            <li
                                v-for="item in shoppingToday.items"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                            >
                                <label
                                    class="flex min-w-0 flex-1 cursor-pointer items-center gap-3"
                                >
                                    <Checkbox
                                        :model-value="
                                            checkedItemIds.includes(item.id)
                                        "
                                        @update:model-value="
                                            (value) =>
                                                toggleShoppingItem(
                                                    item.id,
                                                    Boolean(value),
                                                )
                                        "
                                    />
                                    <span
                                        class="truncate font-body text-body-sm"
                                        :class="
                                            checkedItemIds.includes(item.id)
                                                ? 'text-muted-foreground line-through'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ item.name }}
                                    </span>
                                </label>
                                <span
                                    v-if="item.category"
                                    class="inline-flex shrink-0 items-center rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground"
                                >
                                    {{ item.category }}
                                </span>
                            </li>
                        </ul>
                        <Empty v-else variant="inset">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <ShoppingBasket />
                                </EmptyMedia>
                                <EmptyTitle>
                                    {{
                                        t('dashboard.shoppingToday.emptyTitle')
                                    }}
                                </EmptyTitle>
                                <EmptyDescription>
                                    {{
                                        t(
                                            'dashboard.shoppingToday.emptyDescription',
                                        )
                                    }}
                                </EmptyDescription>
                            </EmptyHeader>
                            <Button as-child>
                                <Link :href="listsIndex.url()">
                                    <Plus aria-hidden="true" />
                                    {{ t('dashboard.shoppingToday.addFirst') }}
                                </Link>
                            </Button>
                        </Empty>
                    </section>

                    <section
                        v-if="showHouseholdEconomy && household"
                        class="flex flex-col gap-5 rounded-lg border border-border bg-card p-6"
                    >
                        <div
                            class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('dashboard.empty.expenses.title') }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t('dashboard.empty.expenses.subtitle', {
                                            name: household.name,
                                        })
                                    }}
                                </p>
                            </div>
                            <Link
                                :href="householdEconomyIndex.url(household.id)"
                                class="inline-flex shrink-0 items-center gap-1 font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('dashboard.empty.expenses.viewAll') }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>

                        <div
                            class="flex flex-col items-start justify-between gap-5 rounded-md bg-secondary px-6 py-7 sm:flex-row sm:items-center"
                        >
                            <div class="flex min-w-0 items-start gap-4">
                                <EmptyMedia
                                    variant="icon"
                                    class="mb-0 shrink-0"
                                >
                                    <Wallet />
                                </EmptyMedia>
                                <div class="min-w-0">
                                    <p
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            t(
                                                'dashboard.empty.expenses.emptyTitle',
                                            )
                                        }}
                                    </p>
                                    <p
                                        class="mt-1 font-body text-body-sm text-pretty text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'dashboard.empty.expenses.emptyDescription',
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="expenseCreateHref"
                                as-child
                                variant="outline"
                                class="shrink-0"
                            >
                                <Link :href="expenseCreateHref">
                                    <Plus aria-hidden="true" />
                                    {{ t('dashboard.empty.expenses.register') }}
                                </Link>
                            </Button>
                        </div>
                    </section>
                </div>

                <div class="col-span-12 flex flex-col gap-6 lg:col-span-5">
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div
                            class="flex size-12 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                        >
                            <BookOpen class="size-6" aria-hidden="true" />
                        </div>
                        <div>
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('dashboard.empty.recipes.title') }}
                            </h2>
                            <p
                                class="mt-1 font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{ t('dashboard.empty.recipes.description') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <Button
                                v-can="'recipes.create'"
                                as-child
                                class="flex-1"
                            >
                                <Link :href="createRecipe.url()">
                                    <Plus aria-hidden="true" />
                                    {{
                                        t('dashboard.empty.recipes.createFirst')
                                    }}
                                </Link>
                            </Button>
                            <Button as-child variant="secondary">
                                <Link :href="recipesIndex.url()">
                                    {{ t('dashboard.empty.recipes.explore') }}
                                </Link>
                            </Button>
                        </div>
                    </section>

                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('dashboard.empty.members.title') }}
                            </h2>
                            <Badge
                                variant="secondary"
                                class="shrink-0 font-caption text-caption"
                            >
                                {{ t('dashboard.empty.members.onlyYou') }}
                            </Badge>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-md bg-secondary p-3"
                        >
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent font-label text-label-md text-accent-foreground"
                            >
                                {{ userInitial }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate font-label text-label-md text-foreground"
                                >
                                    {{ String(page.props.auth.user.name) }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        isCreator
                                            ? t(
                                                  'dashboard.empty.members.creator',
                                              )
                                            : t(
                                                  'dashboard.empty.members.member',
                                              )
                                    }}
                                </p>
                            </div>
                        </div>

                        <p
                            class="font-caption text-caption text-pretty text-muted-foreground"
                        >
                            {{
                                t('dashboard.empty.members.hint', {
                                    name: household?.name ?? '',
                                })
                            }}
                        </p>

                        <Button
                            v-if="household"
                            v-can="'households.edit'"
                            as-child
                            variant="outline"
                            class="w-full"
                        >
                            <Link :href="householdSettingsUrl ?? ''">
                                <UserPlus aria-hidden="true" />
                                {{ t('dashboard.empty.members.invite') }}
                            </Link>
                        </Button>
                    </section>

                    <QuickAccessSection
                        :can-lists="can.lists"
                        :can-recipes="can.recipes"
                        :has-personal-economy="can.personalEconomy"
                    />
                </div>
            </div>
        </template>

        <template v-else>
            <DashboardStatsGrid
                :household-id="household?.id ?? null"
                :pending-items-count="listCounts?.pendingItems ?? null"
                :active-lists-count="listCounts?.activeLists ?? null"
                :recipes-count="statsRecipesCount"
                :household-economy="householdEconomy"
                :personal-economy="personalEconomy"
                :show-lists="can.lists"
                :show-recipes="can.recipes"
                :show-household-economy="showHouseholdEconomy"
                :show-personal-economy="showPersonalEconomy"
            />

            <ModuleTiles
                :can="can"
                :pending-items-count="listCounts?.pendingItems ?? null"
                :active-lists-count="listCounts?.activeLists ?? null"
                :household-recipes-count="householdRecipesCount"
            />

            <div class="grid grid-cols-12 items-start gap-6">
                <div class="col-span-12 flex flex-col gap-6 lg:col-span-7">
                    <section
                        v-if="can.lists"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div
                            class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('dashboard.shoppingToday.title') }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{ t('dashboard.shoppingToday.subtitle') }}
                                </p>
                            </div>
                            <Link
                                :href="listsIndex.url()"
                                class="inline-flex shrink-0 items-center gap-1 font-label text-label-md text-primary hover:underline"
                            >
                                {{
                                    t('dashboard.shoppingToday.viewAll', {
                                        count:
                                            shoppingToday?.total ??
                                            listCounts?.pendingItems ??
                                            0,
                                    })
                                }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>

                        <div
                            v-if="shoppingToday === undefined"
                            class="flex flex-col gap-2"
                        >
                            <Skeleton
                                v-for="i in 3"
                                :key="i"
                                class="h-9 w-full"
                            />
                        </div>
                        <ul
                            v-else-if="shoppingToday.items.length"
                            class="flex flex-col divide-y divide-border"
                        >
                            <li
                                v-for="item in shoppingToday.items"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                            >
                                <label
                                    class="flex min-w-0 flex-1 cursor-pointer items-center gap-3"
                                >
                                    <Checkbox
                                        :model-value="
                                            checkedItemIds.includes(item.id)
                                        "
                                        @update:model-value="
                                            (value) =>
                                                toggleShoppingItem(
                                                    item.id,
                                                    Boolean(value),
                                                )
                                        "
                                    />
                                    <span
                                        class="truncate font-body text-body-sm"
                                        :class="
                                            checkedItemIds.includes(item.id)
                                                ? 'text-muted-foreground line-through'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ item.name }}
                                    </span>
                                </label>
                                <span
                                    v-if="item.category"
                                    class="inline-flex shrink-0 items-center rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground"
                                >
                                    {{ item.category }}
                                </span>
                            </li>
                        </ul>
                        <Empty v-else variant="inset">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <ShoppingBasket />
                                </EmptyMedia>
                                <EmptyTitle>
                                    {{
                                        t('dashboard.shoppingToday.emptyTitle')
                                    }}
                                </EmptyTitle>
                                <EmptyDescription>
                                    {{
                                        t(
                                            'dashboard.shoppingToday.emptyDescription',
                                        )
                                    }}
                                </EmptyDescription>
                            </EmptyHeader>
                            <Button as-child>
                                <Link :href="listsIndex.url()">
                                    <Plus aria-hidden="true" />
                                    {{ t('dashboard.shoppingToday.addFirst') }}
                                </Link>
                            </Button>
                        </Empty>
                    </section>

                    <DashboardRecentTransactions
                        v-if="can.personalEconomy && recentTransactions"
                        :transactions="recentTransactions.items"
                        :total="recentTransactions.total"
                        :household-name="household?.name ?? null"
                    />
                </div>

                <div class="col-span-12 flex flex-col gap-6 lg:col-span-5">
                    <section
                        class="flex flex-col overflow-hidden rounded-lg border border-border bg-card"
                    >
                        <template v-if="recipeOfDay === undefined">
                            <Skeleton class="h-40 w-full rounded-none" />
                            <div class="flex flex-col gap-3 p-5">
                                <Skeleton class="h-5 w-2/3" />
                                <Skeleton class="h-4 w-full" />
                                <div class="flex gap-2 pt-1">
                                    <Skeleton class="h-10 flex-1" />
                                    <Skeleton class="h-10 flex-1" />
                                </div>
                            </div>
                        </template>
                        <template v-else-if="recipeOfDay">
                            <div
                                class="relative h-40 w-full overflow-hidden bg-secondary"
                            >
                                <img
                                    v-if="recipeOfDay.cover_image_url"
                                    :src="recipeOfDay.cover_image_url"
                                    :alt="recipeOfDay.name"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-muted-foreground"
                                >
                                    <UtensilsCrossed
                                        class="size-8"
                                        aria-hidden="true"
                                    />
                                </div>
                                <span
                                    class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-card px-2.5 py-1 font-caption text-caption text-foreground shadow-sm"
                                >
                                    <Sparkles
                                        class="size-3.5 text-primary"
                                        aria-hidden="true"
                                    />
                                    {{ t('dashboard.recipeToday.badge') }}
                                </span>
                            </div>
                            <div class="flex flex-col gap-3 p-5">
                                <div>
                                    <h2
                                        class="font-title text-title-md text-foreground"
                                    >
                                        {{ recipeOfDay.name }}
                                    </h2>
                                    <p
                                        v-if="recipeOfDayMeta"
                                        class="font-body text-body-sm text-muted-foreground"
                                    >
                                        {{ recipeOfDayMeta }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 pt-1">
                                    <Button
                                        as-child
                                        variant="secondary"
                                        class="flex-1"
                                    >
                                        <Link
                                            :href="
                                                recipeShow.url(recipeOfDay.id)
                                            "
                                        >
                                            {{
                                                t(
                                                    'dashboard.recipeToday.viewRecipe',
                                                )
                                            }}
                                        </Link>
                                    </Button>
                                    <Button as-child class="flex-1">
                                        <Link
                                            :href="
                                                recipeCook.url(recipeOfDay.id)
                                            "
                                        >
                                            <ChefHat aria-hidden="true" />
                                            {{
                                                t('dashboard.recipeToday.cook')
                                            }}
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        </template>
                        <div v-else class="flex flex-col gap-4 p-5">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('dashboard.recipeToday.title') }}
                            </h2>
                            <Empty variant="dashed">
                                <EmptyHeader>
                                    <EmptyMedia variant="icon">
                                        <UtensilsCrossed />
                                    </EmptyMedia>
                                    <EmptyTitle>
                                        {{
                                            t(
                                                'dashboard.recipeToday.emptyTitle',
                                            )
                                        }}
                                    </EmptyTitle>
                                    <EmptyDescription>
                                        {{
                                            t(
                                                'dashboard.recipeToday.emptyDescription',
                                            )
                                        }}
                                    </EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        </div>
                    </section>

                    <section
                        v-if="showEconomy"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('dashboard.economySection.title') }}
                            </h2>
                            <div
                                v-if="
                                    showHouseholdEconomy && showPersonalEconomy
                                "
                                class="inline-flex rounded-md bg-secondary p-0.5"
                                role="tablist"
                                :aria-label="
                                    t('dashboard.economySection.title')
                                "
                            >
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="economyTab === 'household'"
                                    class="rounded-sm px-3 py-1 font-caption text-caption transition-colors"
                                    :class="
                                        economyTab === 'household'
                                            ? 'bg-card text-foreground shadow-sm'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="economyTab = 'household'"
                                >
                                    {{ t('dashboard.tabHousehold') }}
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="economyTab === 'personal'"
                                    class="rounded-sm px-3 py-1 font-caption text-caption transition-colors"
                                    :class="
                                        economyTab === 'personal'
                                            ? 'bg-card text-foreground shadow-sm'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="economyTab = 'personal'"
                                >
                                    {{ t('dashboard.tabPersonal') }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="
                                economyTab === 'household' &&
                                showHouseholdEconomy
                            "
                            class="flex flex-col gap-3"
                        >
                            <div
                                v-if="householdEconomy"
                                class="grid grid-cols-3 gap-2 rounded-md bg-secondary p-3"
                            >
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('economy.stats.expenses') }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                householdEconomy.totals
                                                    .expenses_minor,
                                                householdEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('economy.stats.income') }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                householdEconomy.totals
                                                    .income_minor,
                                                householdEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'dashboard.economySection.available',
                                            )
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-primary tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                householdEconomy.totals
                                                    .balance_minor,
                                                householdEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div
                                v-else
                                class="grid grid-cols-3 gap-2 rounded-md bg-secondary p-3"
                            >
                                <Skeleton
                                    v-for="i in 3"
                                    :key="i"
                                    class="h-10 w-full"
                                />
                            </div>
                            <Link
                                v-if="household"
                                :href="householdEconomyIndex.url(household.id)"
                                class="inline-flex items-center gap-1 self-start font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('dashboard.viewHouseholdEconomy') }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>

                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-if="personalEconomy"
                                class="grid grid-cols-3 gap-2 rounded-md bg-secondary p-3"
                            >
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('dashboard.economySection.own') }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                personalEconomy.totals
                                                    .own_minor,
                                                personalEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('dashboard.economySection.shared')
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                personalEconomy.totals
                                                    .shared_participation_minor,
                                                personalEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('dashboard.economySection.total')
                                        }}
                                    </span>
                                    <p
                                        class="font-label text-label-md text-primary tabular-nums"
                                    >
                                        {{
                                            formatMoney(
                                                personalEconomy.totals
                                                    .personal_total_minor,
                                                personalEconomy.currency,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div
                                v-else
                                class="grid grid-cols-3 gap-2 rounded-md bg-secondary p-3"
                            >
                                <Skeleton
                                    v-for="i in 3"
                                    :key="i"
                                    class="h-10 w-full"
                                />
                            </div>
                            <p
                                v-if="personalEconomy"
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('dashboard.ownDetail', {
                                        privateAmount: formatMoney(
                                            personalEconomy.totals
                                                .without_house_minor,
                                            personalEconomy.currency,
                                        ),
                                    })
                                }}
                            </p>
                            <Link
                                :href="personalEconomyIndex.url()"
                                class="inline-flex items-center gap-1 self-start font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('dashboard.viewMyEconomy') }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </section>

                    <QuickAccessSection
                        :can-lists="can.lists"
                        :can-recipes="can.recipes"
                        :has-personal-economy="can.personalEconomy"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
