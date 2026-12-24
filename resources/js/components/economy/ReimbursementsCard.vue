<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { EconomyExternalReimbursement } from './types';

const props = withDefaults(
    defineProps<{
        items: EconomyExternalReimbursement[];
        householdId?: string | null;
    }>(),
    { householdId: null },
);

const { t, locale } = useI18n();

const pendingTotal = computed(() => {
    const firstPending = props.items.find((item) => item.status === 'pending');

    if (!firstPending) {
        return null;
    }

    const total = props.items
        .filter((item) => item.status === 'pending')
        .reduce((sum, item) => sum + item.amount_minor, 0);

    return {
        minor: total,
        currency: firstPending.currency,
    };
});

function initials(name: string | null): string {
    return (name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat(String(locale.value), {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function statusLabel(status: string): string {
    return status === 'paid'
        ? t('economy.index.markedPaid')
        : t('economy.index.pending');
}

function markPaidUrl(item: EconomyExternalReimbursement): string {
    const householdId =
        item.household_id !== undefined ? item.household_id : props.householdId;

    return householdId
        ? `/households/${householdId}/economy/reimbursements/${item.transaction_id}/paid`
        : `/economy/me/reimbursements/${item.transaction_id}/paid`;
}

function markPaid(item: EconomyExternalReimbursement): void {
    router.post(markPaidUrl(item), {}, { preserveScroll: true });
}
</script>

<template>
    <section
        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
    >
        <div class="flex items-start justify-between gap-2">
            <div>
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('economy.index.reimbursementsTitle') }}
                </h2>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('economy.index.reimbursementsSubtitle') }}
                </p>
            </div>
            <Badge v-if="pendingTotal" variant="accent" class="shrink-0">
                {{
                    t('economy.index.reimbursementsPending', {
                        amount: formatMoney(
                            pendingTotal.minor,
                            pendingTotal.currency,
                        ),
                    })
                }}
            </Badge>
        </div>

        <p
            v-if="items.length === 0"
            class="rounded-md border border-dashed border-border px-4 py-3 font-caption text-caption text-muted-foreground"
        >
            {{ t('economy.index.reimbursementsEmpty') }}
        </p>

        <div
            v-for="item in items"
            :key="item.transaction_id"
            class="flex items-center justify-between gap-3 rounded-md border border-border bg-background px-4 py-3"
        >
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent font-label text-caption text-accent-foreground"
                    aria-hidden="true"
                >
                    {{ initials(item.contact_name) }}
                </div>
                <div class="min-w-0">
                    <p
                        class="truncate font-label text-label-md text-foreground"
                    >
                        {{ item.contact_name ?? item.title }}
                    </p>
                    <p
                        class="truncate font-caption text-caption text-muted-foreground"
                    >
                        {{ item.title }} · {{ formatDate(item.occurred_at) }} ·
                        {{ statusLabel(item.status) }}
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <span class="font-code text-label-md text-primary tabular-nums">
                    +{{ formatMoney(item.amount_minor, item.currency) }}
                </span>
                <Button
                    v-if="item.status === 'pending' && item.can_mark_paid"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="markPaid(item)"
                >
                    {{ t('economy.index.markPaid') }}
                </Button>
                <Badge v-else-if="item.status === 'paid'" variant="accent">
                    <Check class="size-3" aria-hidden="true" />
                    {{ t('economy.index.markedPaid') }}
                </Badge>
                <Badge v-else variant="secondary">
                    {{ t('economy.index.pending') }}
                </Badge>
            </div>
        </div>
    </section>
</template>
