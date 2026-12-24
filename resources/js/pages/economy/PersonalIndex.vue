<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Lock, Plus } from '@lucide/vue';
import { computed, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import MovementsTable from '@/components/economy/MovementsTable.vue';
import ReimbursementsCard from '@/components/economy/ReimbursementsCard.vue';
import type {
    EconomyExternalReimbursement,
    EconomyPersonalTotals,
    EconomyTransaction,
} from '@/components/economy/types';
import { Button } from '@/components/ui/button';
import { vCan } from '@/directives/can';
import { create as meCreate, index as meIndex } from '@/routes/economy/me';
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
const props = defineProps<{
    transactions: {
        data: EconomyTransaction[];
        meta?: PaginationMeta;
    } & Partial<PaginationMeta>;
    totals: EconomyPersonalTotals;
    currency?: string;
    external_reimbursements?: EconomyExternalReimbursement[];
    filters: Record<string, string | number | undefined>;
    summary?: EconomySummary;
}>();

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

const currency = computed(() => props.currency ?? 'EUR');
const personalTotalMinor = computed(
    () => props.totals.personal_total_minor ?? 0,
);
const reimbursements = computed(() =>
    (props.external_reimbursements ?? []).map((item) => {
        const transaction = props.transactions.data.find(
            (candidate) => candidate.id === item.transaction_id,
        );

        return transaction
            ? { ...item, household_id: transaction.household_id }
            : item;
    }),
);

const monthLabel = computed(() => {
    const period = props.summary?.period;

    if (!period) {
        return '';
    }

    const [year, month] = period.split('-').map(Number);
    const label = new Intl.DateTimeFormat(String(locale.value), {
        month: 'long',
        year: 'numeric',
    }).format(new Date(year, (month || 1) - 1, 1));

    return label.charAt(0).toUpperCase() + label.slice(1);
});

const headerSubtitle = computed(() =>
    monthLabel.value
        ? `${monthLabel.value} · ${t('economy.index.personalAccount')}`
        : t('economy.index.personalAccount'),
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [{ title: 'economy.myEconomy', href: meIndex.url() }],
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
            <Button v-can="'economy.me.store'" as-child class="shrink-0">
                <Link :href="meCreate.url()">
                    <Plus class="size-4" aria-hidden="true" />
                    {{ t('economy.index.newMovement') }}
                </Link>
            </Button>
        </header>

        <article
            class="flex items-center justify-between gap-4 rounded-lg border border-border bg-card p-5"
        >
            <div class="flex flex-col gap-1">
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('economy.index.personalTotalTitle') }}
                </span>
                <p
                    class="font-headline text-headline-lg text-foreground tabular-nums"
                >
                    {{ formatMoney(personalTotalMinor, currency) }}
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
            :transactions="transactions.data"
            variant="personal"
            :pagination="pagination"
            :filters="filters"
            :index-url="meIndex.url()"
        />

        <ReimbursementsCard :items="reimbursements" />
    </div>
</template>
