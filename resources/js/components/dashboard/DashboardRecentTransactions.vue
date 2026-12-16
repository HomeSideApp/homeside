<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Receipt } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { EconomyTransaction } from '@/components/economy/types';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { show as personalShow } from '@/routes/economy/me';
import { index as personalEconomyIndex } from '@/routes/economy/me';
import { show as householdShow } from '@/routes/households/economy';

const props = defineProps<{
    transactions: EconomyTransaction[];
    total: number;
    householdName?: string | null;
}>();

const { t, locale } = useI18n();

/**
 * Format the movement date, falling back to "no date" when the ticket date was unreadable.
 *
 * The dashboard deliberately shows the same date the API exposes instead of hiding the movement.
 */
function formatDate(transaction: EconomyTransaction): string {
    if (!transaction.occurred_at) {
        return t('dashboard.noDate');
    }

    return new Date(transaction.occurred_at).toLocaleDateString(
        String(locale.value),
    );
}

/**
 * Resolve the detail link, routing household movements through the household scope.
 */
function detailUrl(transaction: EconomyTransaction): string {
    return transaction.household_id
        ? householdShow({
              household: transaction.household_id,
              transaction: transaction.id,
          }).url
        : personalShow(transaction.id).url;
}

/**
 * Render a movement amount with its currency, keeping the account precision from the API.
 */
function formatTransactionAmount(transaction: EconomyTransaction): string {
    return `${transaction.amount} ${
        transaction.currency === 'EUR' ? '€' : transaction.currency
    }`;
}

const hasMore = computed(() => props.total > props.transactions.length);
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
    >
        <div
            class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
        >
            <div>
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('dashboard.recentMovements') }}
                </h2>
                <p class="font-body text-body-sm text-muted-foreground">
                    {{
                        t('dashboard.recentSubtitle', {
                            name: householdName ?? t('dashboard.privateOrigin'),
                        })
                    }}
                </p>
            </div>
            <Link
                :href="personalEconomyIndex.url()"
                class="inline-flex shrink-0 items-center gap-1 font-label text-label-md text-primary hover:underline"
            >
                {{ t('dashboard.viewAll') }}
                <ArrowRight class="size-4" aria-hidden="true" />
            </Link>
        </div>

        <Empty v-if="transactions.length === 0" variant="inset">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Receipt />
                </EmptyMedia>
                <EmptyTitle>{{ t('dashboard.noMovements') }}</EmptyTitle>
                <EmptyDescription>
                    {{ t('dashboard.noMovementsHint') }}
                </EmptyDescription>
            </EmptyHeader>
        </Empty>

        <ul v-else class="flex flex-col divide-y divide-border">
            <li
                v-for="transaction in transactions"
                :key="transaction.id"
                class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                    >
                        <Receipt class="size-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <Link
                            :href="detailUrl(transaction)"
                            class="block truncate font-label text-label-md text-foreground hover:underline"
                        >
                            {{ transaction.title }}
                        </Link>
                        <p
                            class="truncate font-caption text-caption text-muted-foreground"
                        >
                            {{ formatDate(transaction) }} ·
                            {{
                                transaction.origin ??
                                t('dashboard.privateOrigin')
                            }}
                        </p>
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <p
                        class="font-label text-label-md tabular-nums"
                        :class="
                            transaction.type === 'income'
                                ? 'text-success'
                                : 'text-foreground'
                        "
                    >
                        {{ transaction.type === 'income' ? '+' : '−' }}
                        {{ formatTransactionAmount(transaction) }}
                    </p>
                </div>
            </li>
        </ul>

        <p
            v-if="hasMore"
            class="font-caption text-caption text-muted-foreground"
        >
            {{
                t('dashboard.moreMovements', {
                    count: total - transactions.length,
                })
            }}
        </p>
    </section>
</template>
