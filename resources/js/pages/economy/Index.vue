<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import TransactionTable from '@/components/economy/TransactionTable.vue';
import type {
    EconomyMember,
    EconomyTransaction,
} from '@/components/economy/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { StatusBadge } from '@/components/ui/status-badge';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { vCan } from '@/directives/can';
import { index as meIndex } from '@/routes/economy/me';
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
    };
    members: EconomyMember[];
    filters: Record<string, string | number | undefined>;
    summary: EconomySummary;
}>();

const categoryColors = [
    'bg-primary',
    'bg-brand-seaglass',
    'bg-brand-sage',
    'bg-brand-moss',
    'bg-accent',
] as const;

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
const canViewPersonal = computed(() =>
    (page.props.auth.permissions ?? []).includes('economy.me.index'),
);
const monthLabel = computed(() => {
    const [year, month] = props.summary.period.split('-').map(Number);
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

        <Tabs :model-value="'household'" class="w-fit">
            <TabsList class="w-80">
                <TabsTrigger value="household" as-child>
                    <Link :href="economyIndex.url(household.id)">
                        {{ t('economy.index.tabs.household') }}
                    </Link>
                </TabsTrigger>
                <TabsTrigger
                    value="personal"
                    :disabled="!canViewPersonal"
                    as-child
                >
                    <Link v-if="canViewPersonal" :href="meIndex.url()">
                        {{ t('economy.index.tabs.personal') }}
                    </Link>
                    <span v-else>
                        {{ t('economy.index.tabs.personal') }}
                    </span>
                </TabsTrigger>
            </TabsList>
        </Tabs>

        <section class="grid grid-cols-12 items-stretch gap-6">
            <Card class="col-span-12 justify-between gap-3 p-5 lg:col-span-5">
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
                            {{ formatMoney(summary.balance_minor, 'EUR') }}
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
                                          Math.abs(summary.balance_minor),
                                          'EUR',
                                      ),
                                  })
                                : t('economy.index.toCover', {
                                      amount: formatMoney(
                                          Math.abs(summary.balance_minor),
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

            <Card class="col-span-12 justify-between gap-4 p-5 lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('economy.index.categoryDistribution') }}
                    </h2>
                    <div class="flex items-center gap-2">
                        <StatusBadge tone="neutral">
                            {{ t('economy.index.comingSoon') }}
                        </StatusBadge>
                        <Button variant="link" size="xs" disabled>
                            {{ t('economy.index.settleMonth') }}
                        </Button>
                    </div>
                </div>

                <div
                    v-if="summary.categories.length"
                    class="flex flex-col gap-3"
                >
                    <div
                        class="flex h-3 w-full gap-0.5 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <div
                            v-for="(category, index) in summary.categories"
                            :key="category.name ?? `uncategorized-${index}`"
                            class="h-full"
                            :class="
                                categoryColors[index % categoryColors.length]
                            "
                            :style="{ width: `${category.percentage}%` }"
                        />
                    </div>
                    <div
                        class="flex flex-wrap items-center gap-x-6 gap-y-2 text-muted-foreground"
                    >
                        <span
                            v-for="(category, index) in summary.categories"
                            :key="category.name ?? `legend-${index}`"
                            class="inline-flex items-center gap-1.5 font-caption text-caption"
                        >
                            <span
                                class="size-2.5 rounded-full"
                                :class="
                                    categoryColors[
                                        index % categoryColors.length
                                    ]
                                "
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

        <TransactionTable
            mode="recent"
            :transactions="transactions.data"
            :pagination="pagination"
            :filters="filters"
            :household-id="household.id"
        />
    </div>
</template>
