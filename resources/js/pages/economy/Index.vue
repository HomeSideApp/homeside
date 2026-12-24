<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { ArrowRight, Lock, Plus } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import MovementsTable from '@/components/economy/MovementsTable.vue';
import ReimbursementsCard from '@/components/economy/ReimbursementsCard.vue';
import type {
    EconomyCategoryStat,
    EconomyExternalReimbursement,
    EconomyMember,
    EconomyPersonalTotals,
    EconomyTransaction,
} from '@/components/economy/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { StatusBadge } from '@/components/ui/status-badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { vCan } from '@/directives/can';
import {
    create as economyCreate,
    index as economyIndex,
} from '@/routes/households/economy';
import type { PaginationMeta } from '@/types';

interface EconomySummary {
    period: string;
    expenses_minor: number;
    income_minor: number;
    balance_minor: number;
    categories: Array<{
        name: string | null;
        total_minor: number;
        percentage: number;
    }>;
    by_category?: EconomyCategoryStat[];
}

interface PersonalBlock {
    currency?: string;
    totals: EconomyPersonalTotals;
    transactions:
        | EconomyTransaction[]
        | ({
              data: EconomyTransaction[];
              meta?: PaginationMeta;
          } & Partial<PaginationMeta>);
    external_reimbursements?: EconomyExternalReimbursement[];
}

const { t, locale } = useI18n();
const page = usePage();
const props = defineProps<{
    household: { id: string; name: string };
    transactions: {
        data: EconomyTransaction[];
        meta?: PaginationMeta;
    } & Partial<PaginationMeta>;
    stats: {
        period: string | null;
        expenses_minor: number;
        income_minor: number;
        balance_minor: number;
        personal_expenses_minor: number;
        shared_expenses_minor: number;
        by_currency: Record<string, number>;
        by_category?: EconomyCategoryStat[];
    };
    members: EconomyMember[];
    filters: Record<string, string | number | undefined>;
    summary: EconomySummary;
    personal?: PersonalBlock | null;
    settle_url?: string | null;
    has_liquidable_settlement?: boolean;
}>();

const activeTab = ref<'household' | 'personal'>('household');

const categoryPalette = [
    'var(--primary)',
    'var(--brand-seaglass)',
    'var(--brand-sage)',
    'var(--brand-moss)',
    'var(--accent)',
];

const pagination = computed<PaginationMeta>(
    () =>
        props.transactions.meta ?? {
            current_page: props.transactions.current_page ?? 1,
            last_page: props.transactions.last_page ?? 1,
            per_page: props.transactions.per_page ?? 15,
            total: props.transactions.total ?? props.transactions.data.length,
            from:
                props.transactions.from ??
                (props.transactions.data.length ? 1 : null),
            to: props.transactions.to ?? props.transactions.data.length,
        },
);

const personalTransactions = computed<EconomyTransaction[]>(() => {
    const list = props.personal?.transactions;

    if (!list) {
        return [];
    }

    return Array.isArray(list) ? list : list.data;
});

const personalPagination = computed<PaginationMeta | null>(() => {
    const list = props.personal?.transactions;

    if (!list || Array.isArray(list)) {
        return null;
    }

    return (
        list.meta ?? {
            current_page: list.current_page ?? 1,
            last_page: list.last_page ?? 1,
            per_page: list.per_page ?? 15,
            total: list.total ?? list.data.length,
            from: list.from ?? (list.data.length ? 1 : null),
            to: list.to ?? list.data.length,
        }
    );
});

const personalCurrency = computed(() => props.personal?.currency ?? 'EUR');
const personalTotalMinor = computed(
    () => props.personal?.totals.personal_total_minor ?? 0,
);
const personalReimbursements = computed<EconomyExternalReimbursement[]>(() =>
    (props.personal?.external_reimbursements ?? []).map((item) => {
        const transaction = personalTransactions.value.find(
            (candidate) => candidate.id === item.transaction_id,
        );

        return transaction
            ? { ...item, household_id: transaction.household_id }
            : item;
    }),
);

const categoryStats = computed<EconomyCategoryStat[]>(() => {
    if (props.stats.by_category && props.stats.by_category.length > 0) {
        return props.stats.by_category;
    }

    if (props.summary.by_category && props.summary.by_category.length > 0) {
        return props.summary.by_category;
    }

    return props.summary.categories.map((category) => ({
        category_id: null,
        name: category.name,
        color: null,
        amount_minor: category.total_minor,
        percentage: category.percentage,
    }));
});

const settleUrl = computed(
    () =>
        props.settle_url ?? `/households/${props.household.id}/economy/settle`,
);

const canViewPersonal = computed(
    () =>
        Boolean(props.personal) &&
        (page.props.auth.permissions ?? []).includes('economy.me.index'),
);

const monthLabel = computed(() => {
    const period = props.summary.period ?? props.stats.period ?? '';
    const [year, month] = period.split('-').map(Number);
    const label = new Intl.DateTimeFormat(String(locale.value), {
        month: 'long',
        year: 'numeric',
    }).format(new Date(year, (month || 1) - 1, 1));

    return label.charAt(0).toUpperCase() + label.slice(1);
});
const headerSubtitle = computed(
    () =>
        `${monthLabel.value} · ${t('economy.index.activeHousehold', { name: props.household.name })}`,
);
const balanceInFavor = computed(() => props.summary.balance_minor >= 0);

function categoryColor(category: EconomyCategoryStat, index: number): string {
    return (
        category.color ??
        categoryPalette[index % categoryPalette.length] ??
        'var(--primary)'
    );
}

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'economy.title',
                href: economyIndex.url(props.household.id),
            },
        ],
    });
});
</script>

<template>
    <Head :title="t('economy.index.title')" />
    <div
        class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
    >
        <header
            class="flex flex-col gap-4 border-b border-border pb-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div
                class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:gap-3"
            >
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('economy.index.title') }}
                </h1>
                <span class="font-body text-body-sm text-muted-foreground">
                    {{ headerSubtitle }}
                </span>
            </div>
            <Button
                v-can="'households.economy.store'"
                as-child
                class="shrink-0"
            >
                <Link :href="economyCreate.url(household.id)">
                    <Plus class="size-4" aria-hidden="true" />
                    {{ t('economy.index.newMovement') }}
                </Link>
            </Button>
        </header>

        <Tabs v-model="activeTab" class="flex flex-col gap-6">
            <TabsList class="w-80">
                <TabsTrigger value="household">
                    {{ t('economy.index.tabs.household') }}
                </TabsTrigger>
                <TabsTrigger value="personal" :disabled="!canViewPersonal">
                    {{ t('economy.index.tabs.personal') }}
                </TabsTrigger>
            </TabsList>

            <TabsContent value="household" class="flex flex-col gap-6">
                <section class="grid grid-cols-12 items-stretch gap-6">
                    <Card
                        class="col-span-12 justify-between gap-3 p-5 lg:col-span-5"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.index.balanceHousehold') }}
                                </p>
                                <p
                                    class="font-headline text-headline-lg text-foreground tabular-nums"
                                >
                                    {{
                                        formatMoney(
                                            summary.balance_minor,
                                            'EUR',
                                        )
                                    }}
                                </p>
                            </div>
                            <StatusBadge
                                :tone="balanceInFavor ? 'success' : 'pending'"
                                class="shrink-0"
                            >
                                {{
                                    balanceInFavor
                                        ? t('economy.index.inFavor', {
                                              amount: formatMoney(
                                                  Math.abs(
                                                      summary.balance_minor,
                                                  ),
                                                  'EUR',
                                              ),
                                          })
                                        : t('economy.index.toCover', {
                                              amount: formatMoney(
                                                  Math.abs(
                                                      summary.balance_minor,
                                                  ),
                                                  'EUR',
                                              ),
                                          })
                                }}
                            </StatusBadge>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <span
                                class="font-caption text-caption text-foreground tabular-nums"
                            >
                                {{ t('economy.stats.expenses') }}:
                                {{ formatMoney(summary.expenses_minor, 'EUR') }}
                            </span>
                            <span
                                class="font-caption text-caption text-primary tabular-nums"
                            >
                                {{ t('economy.stats.income') }}: +{{
                                    formatMoney(summary.income_minor, 'EUR')
                                }}
                            </span>
                        </div>
                    </Card>

                    <Card
                        class="col-span-12 justify-between gap-4 p-5 lg:col-span-7"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('economy.index.categoryDistribution') }}
                            </h2>
                            <Link
                                :href="settleUrl"
                                class="inline-flex items-center gap-1.5 font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('economy.index.settleAccounts') }}
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>

                        <div
                            v-if="categoryStats.length"
                            class="flex flex-col gap-3"
                        >
                            <div
                                class="flex h-3 w-full gap-0.5 overflow-hidden rounded-full bg-muted"
                                aria-hidden="true"
                            >
                                <div
                                    v-for="(category, index) in categoryStats"
                                    :key="
                                        category.category_id ??
                                        category.name ??
                                        `category-${index}`
                                    "
                                    class="h-full"
                                    :style="{
                                        width: `${category.percentage}%`,
                                        backgroundColor: categoryColor(
                                            category,
                                            index,
                                        ),
                                    }"
                                />
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-x-6 gap-y-2 text-muted-foreground"
                            >
                                <span
                                    v-for="(category, index) in categoryStats"
                                    :key="
                                        category.category_id ??
                                        category.name ??
                                        `legend-${index}`
                                    "
                                    class="inline-flex items-center gap-1.5 font-caption text-caption"
                                >
                                    <span
                                        class="size-2.5 rounded-full"
                                        :style="{
                                            backgroundColor: categoryColor(
                                                category,
                                                index,
                                            ),
                                        }"
                                    />
                                    {{
                                        category.name ??
                                        t('economy.index.uncategorized')
                                    }}
                                    {{ Math.round(category.percentage) }}%
                                </span>
                            </div>
                        </div>

                        <Empty v-else variant="dashed">
                            <EmptyHeader>
                                <EmptyDescription>
                                    {{ t('economy.index.noCategories') }}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    </Card>
                </section>

                <MovementsTable
                    :transactions="transactions.data"
                    variant="household"
                    :household-id="household.id"
                    :pagination="pagination"
                    :filters="filters"
                    :index-url="economyIndex.url(household.id)"
                />
            </TabsContent>

            <TabsContent value="personal" class="flex flex-col gap-6">
                <article
                    class="flex items-center justify-between gap-4 rounded-lg border border-border bg-card p-5"
                >
                    <div class="flex flex-col gap-1">
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.index.personalTotalTitle') }}
                        </span>
                        <p
                            class="font-headline text-headline-lg text-foreground tabular-nums"
                        >
                            {{
                                formatMoney(
                                    personalTotalMinor,
                                    personalCurrency,
                                )
                            }}
                        </p>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('economy.index.personalTotalDescription') }}
                        </p>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-secondary px-3 py-1 font-caption text-caption text-secondary-foreground"
                    >
                        <Lock class="size-3.5" aria-hidden="true" />
                        {{ t('economy.index.personalView') }}
                    </span>
                </article>

                <MovementsTable
                    :transactions="personalTransactions"
                    variant="personal"
                    :household-name="household.name"
                    :pagination="personalPagination"
                />

                <ReimbursementsCard
                    :items="personalReimbursements"
                    :household-id="household.id"
                />
            </TabsContent>
        </Tabs>
    </div>
</template>
