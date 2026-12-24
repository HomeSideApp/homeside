<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarRange,
    CheckCircle2,
    CheckCheck,
    Clock,
    Info,
} from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    currencyLabel,
    formatCurrencyAmount,
    formatEconomyDate,
    formatSignedCurrencyAmount,
    initialsOf,
} from '@/components/economy/format';
import type { EconomyExternalReimbursement } from '@/components/economy/types';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

interface SettleBalanceRow {
    key: string;
    name: string;
    is_external: boolean;
    paid_minor: number;
    share_minor: number;
    net_minor: number;
}

interface SettlePayment {
    id: string | null;
    from_name: string;
    to_name: string;
    from_is_external: boolean;
    to_is_external: boolean;
    amount_minor: number;
    currency: string;
    status: string;
    can_mark_paid: boolean;
    description: string | null;
}

interface SettleCommonExpense {
    id: string;
    title: string;
    account_name: string;
    occurred_at: string | null;
    amount_minor: number;
}

interface SettleCurrency {
    currency: string;
    liquidable_count: number;
    total_minor: number;
    balances: SettleBalanceRow[];
    pending_count: number;
    pending_amount_minor: number;
    common_account_expenses: SettleCommonExpense[];
    payments: SettlePayment[];
    expected_payments: SettlePayment[];
}

interface SettleClosedCycle {
    id: string;
    opened_at: string;
    closed_at: string | null;
    close_reason: string | null;
    left_member_name: string | null;
    expenses_count: number;
    currencies?: Array<{
        currency: string;
        total_minor: number;
        expenses_count: number;
    }>;
}

interface SettleHistoryEntry {
    id: string;
    opened_at: string;
    closed_at: string | null;
    close_reason: string | null;
    left_member_name: string | null;
    expenses_count: number;
    totals: Array<{
        currency: string;
        total_minor: number;
        expenses_count: number;
    }>;
}

const { t, locale } = useI18n();

const props = defineProps<{
    household: { id: string; name: string };
    open_cycle: { id: string | null; opened_at: string };
    last_closed_cycle: SettleClosedCycle | null;
    currencies: SettleCurrency[];
    payments: SettlePayment[];
    expected_payments: SettlePayment[];
    external_reimbursements: EconomyExternalReimbursement[];
    history: SettleHistoryEntry[];
    can_close_cycle: boolean;
    has_liquidable: boolean;
}>();

const economyUrl = computed(() => `/households/${props.household.id}/economy`);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'economy.index.title', href: economyUrl.value },
            { title: 'economy.settle.title' },
        ],
    });
});

const selectedCurrencyCode = ref<string>(
    props.currencies.find((bucket) => bucket.liquidable_count > 0)?.currency ??
        props.currencies[0]?.currency ??
        '',
);

watch(
    () => props.currencies,
    (currencies) => {
        if (
            currencies.some(
                (bucket) => bucket.currency === selectedCurrencyCode.value,
            )
        ) {
            return;
        }

        selectedCurrencyCode.value =
            currencies.find((bucket) => bucket.liquidable_count > 0)
                ?.currency ??
            currencies[0]?.currency ??
            '';
    },
);

const selectedBucket = computed<SettleCurrency | null>(
    () =>
        props.currencies.find(
            (bucket) => bucket.currency === selectedCurrencyCode.value,
        ) ??
        props.currencies[0] ??
        null,
);

const selectedCurrency = computed(
    () => selectedBucket.value?.currency ?? 'EUR',
);

const formatAmount = (minor: number, currency: string): string =>
    formatCurrencyAmount(minor, currency, String(locale.value));

const formatDate = (value: string | null | undefined): string =>
    formatEconomyDate(value, String(locale.value));

const openCycleLabel = computed(() =>
    t('economy.settle.cycleBadge', {
        date: formatDate(props.open_cycle.opened_at),
    }),
);

const lastClosedAt = computed(
    () =>
        props.last_closed_cycle?.closed_at ??
        props.history[0]?.closed_at ??
        null,
);

const openSummaryDescription = computed(() => {
    const base = t('economy.settle.summaryDescription');

    if (!lastClosedAt.value) {
        return base;
    }

    return `${base} ${t('economy.settle.lastClosedAt', {
        date: formatDate(lastClosedAt.value),
    })}`;
});

const totalLiquidableCount = computed(() =>
    props.currencies.reduce((sum, bucket) => sum + bucket.liquidable_count, 0),
);

const totalLiquidableByCurrency = computed(() =>
    props.currencies
        .filter(
            (bucket) => bucket.total_minor > 0 || bucket.liquidable_count > 0,
        )
        .map((bucket) => ({
            currency: bucket.currency,
            label: `${formatAmount(bucket.total_minor, bucket.currency)} (${bucket.currency})`,
        })),
);

const totalPendingCount = computed(() =>
    props.currencies.reduce((sum, bucket) => sum + bucket.pending_count, 0),
);

const totalPendingByCurrency = computed(() =>
    props.currencies
        .filter((bucket) => bucket.pending_count > 0)
        .map((bucket) => ({
            currency: bucket.currency,
            label: formatAmount(bucket.pending_amount_minor, bucket.currency),
        })),
);

const closeTotalsLabel = computed(() =>
    totalLiquidableByCurrency.value.map((row) => row.label).join(' · '),
);

const closePendingLabel = computed(() =>
    totalPendingByCurrency.value.map((row) => row.label).join(' · '),
);

const closeModalBody = computed(() => {
    const expenses =
        totalLiquidableCount.value === 1
            ? t('economy.settle.closeModalExpensesOne')
            : t('economy.settle.closeModalExpensesMany', {
                  count: totalLiquidableCount.value,
              });

    return t('economy.settle.closeModalTemplate', {
        expenses,
        totals: closeTotalsLabel.value,
        date: formatDate(props.open_cycle.opened_at),
    });
});

const closeExcludedNotice = computed(() => {
    if (totalPendingCount.value === 0) {
        return t('economy.settle.closeExcluded');
    }

    return totalPendingCount.value === 1
        ? t('economy.settle.closeExcludedPendingOne', {
              amount: closePendingLabel.value,
          })
        : t('economy.settle.closeExcludedPendingMany', {
              count: totalPendingCount.value,
              amount: closePendingLabel.value,
          });
});

const selectedPayments = computed(() => selectedBucket.value?.payments ?? []);

const selectedExpectedPayments = computed(
    () => selectedBucket.value?.expected_payments ?? [],
);

const paymentCount = computed(
    () => selectedPayments.value.length + selectedExpectedPayments.value.length,
);

const pendingNoticeAmount = computed(() =>
    selectedBucket.value
        ? formatAmount(
              selectedBucket.value.pending_amount_minor,
              selectedBucket.value.currency,
          )
        : '',
);

const historyCount = computed(() => props.history.length);

const balancesCount = computed(
    () => selectedBucket.value?.balances.length ?? 0,
);

const closeDialogOpen = ref(false);
const processing = ref(false);

const canConfirmClose = computed(
    () => props.has_liquidable && totalLiquidableCount.value > 0,
);

function signedAmount(minor: number, currency: string): string {
    return formatSignedCurrencyAmount(minor, currency, String(locale.value));
}

function historyRange(
    entry: Pick<SettleHistoryEntry, 'opened_at' | 'closed_at'>,
): string {
    return t('economy.settle.historyRange', {
        from: formatDate(entry.opened_at),
        to: formatDate(entry.closed_at),
    });
}

function historyCaption(entry: SettleHistoryEntry): string {
    const closed =
        entry.close_reason === 'member_left' && entry.left_member_name
            ? t('economy.settle.historyAutoClosed', {
                  name: entry.left_member_name,
              })
            : t('economy.settle.historyClosedOn', {
                  date: formatDate(entry.closed_at),
              });

    const totals = entry.totals
        .map((row) => formatAmount(row.total_minor, row.currency))
        .join(' · ');

    const parts = [
        closed,
        historyRange(entry),
        t('economy.settle.historyExpenses', { count: entry.expenses_count }),
    ];

    if (totals !== '') {
        parts.push(totals);
    }

    return parts.join(' · ');
}

function historyAmount(entry: SettleHistoryEntry): string {
    if (entry.totals.length === 0) {
        return '—';
    }

    return entry.totals
        .map((row) => formatAmount(row.total_minor, row.currency))
        .join(' · ');
}

function paymentDescription(payment: SettlePayment): string {
    return (
        payment.description ??
        t('economy.settle.paymentDescription', {
            household: props.household.name,
        })
    );
}

function markPaymentPaid(payment: SettlePayment): void {
    if (!payment.id || !payment.can_mark_paid) {
        return;
    }

    router.post(
        `/households/${props.household.id}/economy/settle/payments/${payment.id}/paid`,
        {},
        { preserveScroll: true },
    );
}

function markReimbursementPaid(item: EconomyExternalReimbursement): void {
    const url = item.household_id
        ? `/households/${item.household_id}/economy/reimbursements/${item.transaction_id}/paid`
        : `/economy/me/reimbursements/${item.transaction_id}/paid`;

    router.post(url, {}, { preserveScroll: true });
}

function confirmCloseCycle(): void {
    processing.value = true;

    router.post(
        `/households/${props.household.id}/economy/settle/close`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                closeDialogOpen.value = false;
            },
        },
    );
}

function reimbursementStatus(status: string): string {
    return status === 'paid'
        ? t('economy.index.markedPaid')
        : t('economy.index.pending');
}
</script>

<template>
    <Head :title="t('economy.settle.title')" />

    <div class="flex flex-col">
        <header
            class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 border-b border-border bg-background px-4 py-4 sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child class="shrink-0">
                    <Link
                        :href="economyUrl"
                        :aria-label="t('economy.settle.backToExpenses')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <nav
                        class="flex items-center gap-1.5 text-muted-foreground"
                        :aria-label="t('economy.detail.breadcrumb')"
                    >
                        <Link
                            :href="economyUrl"
                            class="font-caption text-caption hover:text-foreground"
                        >
                            {{ t('economy.index.title') }}
                        </Link>
                        <span
                            class="font-caption text-caption"
                            aria-hidden="true"
                            >/</span
                        >
                        <span class="font-caption text-caption text-foreground">
                            {{ t('economy.settle.title') }}
                        </span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1
                            class="font-headline text-headline-lg text-foreground"
                        >
                            {{ t('economy.settle.title') }}
                        </h1>
                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 font-caption text-caption text-secondary-foreground"
                        >
                            <CalendarRange
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            <span>{{ openCycleLabel }}</span>
                        </span>
                    </div>
                </div>
            </div>
            <Button
                v-if="can_close_cycle"
                class="shrink-0"
                :disabled="!canConfirmClose"
                @click="closeDialogOpen = true"
            >
                <CheckCheck aria-hidden="true" />
                {{ t('economy.settle.closeCycle') }}
            </Button>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div
                    role="note"
                    class="flex flex-1 items-center gap-3 rounded-lg border border-border bg-secondary/70 px-4 py-3"
                >
                    <Info
                        class="size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <p class="font-body text-body-sm text-foreground">
                        {{ t('economy.settle.notice') }}
                    </p>
                </div>
                <div
                    v-if="currencies.length > 0"
                    role="tablist"
                    :aria-label="t('economy.settle.currencyTabsLabel')"
                    class="inline-flex shrink-0 flex-wrap gap-1 rounded-md bg-secondary p-1"
                >
                    <button
                        v-for="bucket in currencies"
                        :key="bucket.currency"
                        type="button"
                        role="tab"
                        :aria-selected="bucket.currency === selectedCurrency"
                        class="h-9 rounded-sm px-3.5 font-label text-label-md tabular-nums transition-colors"
                        :class="
                            bucket.currency === selectedCurrency
                                ? 'border border-border bg-card text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="selectedCurrencyCode = bucket.currency"
                    >
                        {{
                            t('economy.settle.currencyTab', {
                                currency: currencyLabel(bucket.currency),
                                count: bucket.liquidable_count,
                            })
                        }}
                    </button>
                </div>
            </div>

            <div
                v-if="last_closed_cycle"
                role="status"
                class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-primary/40 bg-accent p-5"
            >
                <div class="flex items-start gap-3">
                    <CheckCircle2
                        class="mt-0.5 size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <div class="flex flex-col gap-1">
                        <p
                            class="font-label text-label-md text-accent-foreground"
                        >
                            {{
                                t('economy.settle.closedBannerTitle', {
                                    date: formatDate(
                                        last_closed_cycle.closed_at,
                                    ),
                                })
                            }}
                        </p>
                        <p
                            class="font-body text-body-sm text-pretty text-accent-foreground"
                        >
                            {{ t('economy.settle.closedBannerBody') }}
                        </p>
                    </div>
                </div>
                <Button as-child class="shrink-0">
                    <Link :href="economyUrl">
                        {{ t('economy.settle.backToExpenses') }}
                    </Link>
                </Button>
            </div>

            <section
                v-if="!has_liquidable"
                class="flex flex-col items-center justify-center gap-3 rounded-lg border border-border bg-card p-8 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-secondary text-primary"
                >
                    <CheckCircle2 class="size-6" aria-hidden="true" />
                </div>
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('economy.settle.emptyTitle') }}
                </h2>
                <p
                    class="max-w-md font-body text-body-sm text-muted-foreground"
                >
                    {{
                        t('economy.settle.emptyBody', {
                            date: formatDate(open_cycle.opened_at),
                        })
                    }}
                </p>
            </section>

            <div class="grid grid-cols-12 items-start gap-6">
                <div class="col-span-12 flex flex-col gap-6 lg:col-span-7">
                    <section
                        v-if="selectedBucket"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('economy.settle.activeCaption', {
                                            household: household.name,
                                            date: formatDate(
                                                open_cycle.opened_at,
                                            ),
                                        })
                                    }}
                                </span>
                                <p
                                    class="font-headline text-headline-lg text-foreground tabular-nums"
                                >
                                    {{
                                        formatAmount(
                                            selectedBucket.total_minor,
                                            selectedBucket.currency,
                                        )
                                    }}
                                </p>
                            </div>
                            <Badge variant="accent" class="shrink-0 py-1">
                                {{
                                    t('economy.settle.liquidableCount', {
                                        count: selectedBucket.liquidable_count,
                                    })
                                }}
                            </Badge>
                        </div>
                        <p
                            class="font-body text-body-sm text-pretty text-muted-foreground"
                        >
                            {{ openSummaryDescription }}
                        </p>
                        <div
                            v-if="selectedBucket.pending_count > 0"
                            class="flex items-start gap-2.5 rounded-md border border-border bg-secondary/70 px-3.5 py-3"
                        >
                            <Clock
                                class="mt-0.5 size-4 shrink-0 text-warning-foreground"
                                aria-hidden="true"
                            />
                            <p
                                class="font-caption text-caption text-pretty text-foreground"
                            >
                                {{
                                    selectedBucket.pending_count === 1
                                        ? t('economy.settle.pendingNoticeOne', {
                                              amount: pendingNoticeAmount,
                                          })
                                        : t(
                                              'economy.settle.pendingNoticeMany',
                                              {
                                                  count: selectedBucket.pending_count,
                                                  amount: pendingNoticeAmount,
                                              },
                                          )
                                }}
                            </p>
                        </div>
                        <div
                            v-if="
                                selectedBucket.common_account_expenses.length >
                                0
                            "
                            class="flex flex-col gap-2 border-t border-border pt-3"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('economy.settle.commonPaidTitle') }}
                                </span>
                                <Badge variant="secondary" class="py-0.5">
                                    {{ t('economy.settle.commonPaidBadge') }}
                                </Badge>
                            </div>
                            <div
                                v-for="expense in selectedBucket.common_account_expenses"
                                :key="expense.id"
                                class="flex items-center justify-between gap-3 rounded-md border border-border bg-background px-3.5 py-2.5"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="truncate font-body text-body-sm text-foreground"
                                    >
                                        {{ expense.title }}
                                    </p>
                                    <p
                                        class="truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'economy.settle.commonAccountMeta',
                                                {
                                                    account:
                                                        expense.account_name,
                                                    date: formatDate(
                                                        expense.occurred_at,
                                                    ),
                                                },
                                            )
                                        }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 font-code text-label-md text-muted-foreground tabular-nums"
                                >
                                    {{
                                        formatAmount(
                                            expense.amount_minor,
                                            selectedBucket.currency,
                                        )
                                    }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <section
                        v-if="selectedBucket"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('economy.settle.balanceTitle') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.settle.balanceDescription') }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('economy.settle.participantsCount', {
                                        count: balancesCount,
                                    })
                                }}
                            </span>
                        </div>
                        <p
                            v-if="selectedBucket.balances.length === 0"
                            class="rounded-md border border-dashed border-border px-4 py-3 font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.settle.balancesEmpty') }}
                        </p>
                        <div v-else class="divide-y divide-border">
                            <div
                                v-for="(row, index) in selectedBucket.balances"
                                :key="row.key"
                                class="flex items-center justify-between gap-3 py-3.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full font-label text-label-md"
                                        :class="
                                            row.is_external || index > 0
                                                ? 'bg-secondary text-secondary-foreground'
                                                : 'bg-accent text-accent-foreground'
                                        "
                                    >
                                        {{ initialsOf(row.name) || '?' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <p
                                                class="truncate font-label text-label-md text-foreground"
                                            >
                                                {{ row.name }}
                                            </p>
                                            <Badge
                                                v-if="row.is_external"
                                                variant="secondary"
                                                class="px-2 py-0.5"
                                            >
                                                {{
                                                    t('economy.settle.external')
                                                }}
                                            </Badge>
                                        </div>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'economy.settle.paidAndShare',
                                                    {
                                                        paid: formatAmount(
                                                            row.paid_minor,
                                                            selectedBucket.currency,
                                                        ),
                                                        share: formatAmount(
                                                            row.share_minor,
                                                            selectedBucket.currency,
                                                        ),
                                                    },
                                                )
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 font-label text-label-md tabular-nums"
                                    :class="
                                        row.net_minor > 0
                                            ? 'text-primary'
                                            : row.net_minor < 0
                                              ? 'text-destructive'
                                              : 'text-muted-foreground'
                                    "
                                >
                                    {{
                                        signedAmount(
                                            row.net_minor,
                                            selectedBucket.currency,
                                        )
                                    }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('economy.settle.historyTitle') }}
                            </h2>
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('economy.settle.historyCount', {
                                        count: historyCount,
                                    })
                                }}
                            </span>
                        </div>
                        <p
                            v-if="history.length === 0"
                            class="rounded-md border border-dashed border-border px-4 py-3 font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.settle.historyEmpty') }}
                        </p>
                        <div v-else class="divide-y divide-border">
                            <div
                                v-for="entry in history"
                                :key="entry.id"
                                class="flex items-center justify-between gap-2 py-3 first:pt-0 last:pb-0"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ historyRange(entry) }}
                                    </p>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ historyCaption(entry) }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 font-label text-label-md text-foreground tabular-nums"
                                >
                                    {{ historyAmount(entry) }}
                                </span>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="col-span-12 flex flex-col gap-6 lg:col-span-5">
                    <section
                        v-if="selectedBucket"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('economy.settle.paymentsTitle') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('economy.settle.paymentsHint') }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('economy.settle.paymentsCount', {
                                        count: paymentCount,
                                    })
                                }}
                            </span>
                        </div>

                        <p
                            v-if="paymentCount === 0"
                            class="rounded-md border border-dashed border-border px-4 py-3 font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.settle.paymentsEmpty') }}
                        </p>

                        <div class="flex flex-col gap-3">
                            <div
                                v-for="payment in selectedPayments"
                                :key="
                                    payment.id ??
                                    `${payment.from_name}-${payment.to_name}`
                                "
                                class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-4"
                            >
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ payment.from_name }} →
                                            {{ payment.to_name }}
                                        </p>
                                        <Badge
                                            v-if="
                                                payment.from_is_external ||
                                                payment.to_is_external
                                            "
                                            variant="secondary"
                                            class="px-1.5 py-0.5"
                                        >
                                            {{ t('economy.settle.external') }}
                                        </Badge>
                                    </div>
                                    <p
                                        class="truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            payment.from_is_external ||
                                            payment.to_is_external
                                                ? t(
                                                      'economy.settle.externalParticipantNote',
                                                  )
                                                : paymentDescription(payment)
                                        }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2.5">
                                    <span
                                        class="font-label text-label-md text-foreground tabular-nums"
                                    >
                                        {{
                                            formatAmount(
                                                payment.amount_minor,
                                                payment.currency,
                                            )
                                        }}
                                    </span>
                                    <Button
                                        v-if="
                                            payment.status !== 'paid' &&
                                            payment.can_mark_paid
                                        "
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        @click="markPaymentPaid(payment)"
                                    >
                                        {{ t('economy.index.markPaid') }}
                                    </Button>
                                    <Badge
                                        v-else
                                        :variant="
                                            payment.status === 'paid'
                                                ? 'accent'
                                                : 'secondary'
                                        "
                                    >
                                        {{
                                            payment.status === 'paid'
                                                ? t('economy.index.markedPaid')
                                                : t('economy.index.pending')
                                        }}
                                    </Badge>
                                </div>
                            </div>

                            <template
                                v-if="selectedExpectedPayments.length > 0"
                            >
                                <div
                                    class="flex flex-col gap-1 rounded-md border border-dashed border-border bg-secondary/40 px-3 py-2"
                                >
                                    <span
                                        class="font-caption text-caption text-foreground"
                                    >
                                        {{ t('economy.settle.expectedLabel') }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('economy.settle.expectedHint') }}
                                    </span>
                                </div>
                                <div
                                    v-for="(
                                        payment, index
                                    ) in selectedExpectedPayments"
                                    :key="`expected-${index}-${payment.from_name}-${payment.to_name}`"
                                    class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-4"
                                >
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <p
                                                class="truncate font-label text-label-md text-foreground"
                                            >
                                                {{ payment.from_name }} →
                                                {{ payment.to_name }}
                                            </p>
                                            <Badge
                                                v-if="
                                                    payment.from_is_external ||
                                                    payment.to_is_external
                                                "
                                                variant="secondary"
                                                class="px-1.5 py-0.5"
                                            >
                                                {{
                                                    t('economy.settle.external')
                                                }}
                                            </Badge>
                                        </div>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                payment.from_is_external ||
                                                payment.to_is_external
                                                    ? t(
                                                          'economy.settle.externalParticipantNote',
                                                      )
                                                    : paymentDescription(
                                                          payment,
                                                      )
                                            }}
                                        </p>
                                    </div>
                                    <div
                                        class="flex shrink-0 items-center gap-2.5"
                                    >
                                        <span
                                            class="font-label text-label-md text-foreground tabular-nums"
                                        >
                                            {{
                                                formatAmount(
                                                    payment.amount_minor,
                                                    payment.currency,
                                                )
                                            }}
                                        </span>
                                        <Badge variant="secondary">
                                            {{ t('economy.index.pending') }}
                                        </Badge>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t('economy.settle.reimbursementsTitle')
                                    }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'economy.index.reimbursementsSubtitle',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="external_reimbursements.length === 0"
                            class="rounded-md border border-dashed border-border px-4 py-3 font-caption text-caption text-muted-foreground"
                        >
                            {{ t('economy.index.reimbursementsEmpty') }}
                        </p>
                        <div v-else class="flex flex-col gap-2.5">
                            <div
                                v-for="item in external_reimbursements"
                                :key="item.transaction_id"
                                class="flex items-center justify-between gap-3 rounded-md border border-border bg-background px-3.5 py-3"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent font-label text-caption text-accent-foreground"
                                    >
                                        {{
                                            initialsOf(
                                                item.contact_name ?? item.title,
                                            ) || '?'
                                        }}
                                    </div>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{
                                                item.contact_name ?? item.title
                                            }}
                                        </p>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ item.title }} ·
                                            {{
                                                reimbursementStatus(item.status)
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2.5">
                                    <span
                                        class="font-label text-label-md text-primary tabular-nums"
                                    >
                                        {{
                                            formatAmount(
                                                item.amount_minor,
                                                item.currency,
                                            )
                                        }}
                                    </span>
                                    <Button
                                        v-if="
                                            item.status === 'pending' &&
                                            item.can_mark_paid
                                        "
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        @click="markReimbursementPaid(item)"
                                    >
                                        {{ t('economy.index.markPaid') }}
                                    </Button>
                                    <Badge
                                        v-else
                                        :variant="
                                            item.status === 'paid'
                                                ? 'accent'
                                                : 'secondary'
                                        "
                                    >
                                        {{ reimbursementStatus(item.status) }}
                                    </Badge>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <AlertDialog
        :open="closeDialogOpen"
        @update:open="closeDialogOpen = $event"
    >
        <AlertDialogContent class="gap-4 p-6 sm:max-w-md">
            <div class="flex items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-accent text-primary"
                >
                    <CheckCheck class="size-5" aria-hidden="true" />
                </div>
                <AlertDialogHeader class="flex-1 gap-1">
                    <AlertDialogTitle>
                        {{ t('economy.settle.closeModalTitle') }}
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {{ closeModalBody }}
                    </AlertDialogDescription>
                </AlertDialogHeader>
            </div>
            <div
                class="flex items-start gap-2.5 rounded-md border border-border bg-secondary/70 p-3"
            >
                <Info
                    class="mt-0.5 size-4 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <p
                    class="font-caption text-caption text-pretty text-foreground"
                >
                    {{ closeExcludedNotice }}
                </p>
            </div>
            <AlertDialogFooter class="gap-2 border-t border-border pt-3">
                <AlertDialogCancel variant="outline" :disabled="processing">
                    {{ t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    :disabled="processing || !canConfirmClose"
                    @click.prevent="confirmCloseCycle"
                >
                    <Spinner v-if="processing" aria-hidden="true" />
                    {{ t('economy.settle.confirmClose') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
