<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Landmark, Lock, Receipt } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '@/components/dashboard/chartUtils';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { edit as privateEdit, show as privateShow } from '@/routes/economy/me';
import {
    edit as householdEdit,
    show as householdShow,
} from '@/routes/households/economy';
import type { PaginationMeta } from '@/types';
import type { EconomyTransaction } from './types';

const props = withDefaults(
    defineProps<{
        transactions: EconomyTransaction[];
        variant?: 'household' | 'personal';
        householdId?: string | null;
        householdName?: string | null;
        pagination?: PaginationMeta | null;
        filters?: Record<string, string | number | undefined>;
        indexUrl?: string;
    }>(),
    {
        variant: 'household',
        householdId: null,
        householdName: null,
        pagination: null,
        filters: () => ({}),
        indexUrl: '',
    },
);

const { t, locale } = useI18n();
const page = usePage();

const title = computed(() =>
    props.variant === 'household'
        ? t('economy.index.recentMovements')
        : t('economy.index.personalMovements'),
);

const subtitle = computed(() =>
    props.variant === 'personal'
        ? t('economy.index.personalMovementsSubtitle')
        : '',
);

const emptyTitle = computed(() =>
    props.variant === 'household'
        ? t('economy.transaction.none')
        : t('economy.transaction.nonePersonal'),
);

function amountMinor(transaction: EconomyTransaction): number {
    if (typeof transaction.amount_minor === 'number') {
        return transaction.amount_minor;
    }

    return Math.round((Number(transaction.amount) || 0) * 100);
}

function personalShareMinor(transaction: EconomyTransaction): number {
    if (
        transaction.scope === 'shared' &&
        transaction.type === 'expense' &&
        transaction.participants?.length
    ) {
        const userId = String(page.props.auth.user.id);
        const participant = transaction.participants.find(
            (item) => item.household_member?.user?.id === userId,
        );

        if (participant) {
            return typeof participant.amount_minor === 'number'
                ? participant.amount_minor
                : Math.round((Number(participant.amount) || 0) * 100);
        }
    }

    return amountMinor(transaction);
}

function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat(String(locale.value), {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function formatShortDate(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat(String(locale.value), {
        day: '2-digit',
        month: 'short',
    }).format(new Date(value));
}

function isCommonAccount(transaction: EconomyTransaction): boolean {
    const account = transaction.account;

    if (!account) {
        return false;
    }

    return (
        Boolean(account.is_household_common) ||
        account.scope === 'household' ||
        account.scope === 'common' ||
        (account.household_id ?? null) !== null
    );
}

function isSettled(transaction: EconomyTransaction): boolean {
    return Boolean(
        transaction.is_read_only ||
        transaction.settlement_cycle_id ||
        transaction.settled_at,
    );
}

function isLiquidable(transaction: EconomyTransaction): boolean {
    return (
        transaction.type === 'expense' &&
        transaction.scope === 'shared' &&
        transaction.payment_status === 'paid' &&
        !isCommonAccount(transaction) &&
        !isSettled(transaction)
    );
}

function householdPlaceAccount(transaction: EconomyTransaction): string {
    const parts = [transaction.place, transaction.account?.name].filter(
        (value): value is string => Boolean(value),
    );
    let label = parts.join(' · ');

    if (isLiquidable(transaction)) {
        label = label
            ? `${label} ${t('economy.index.chips.inSettlement')}`
            : t('economy.index.chips.inSettlement');
    }

    return label || '—';
}

function householdSplitContact(transaction: EconomyTransaction): string {
    if (transaction.scope !== 'shared') {
        return t('economy.index.visibleOnlyYou');
    }

    const participants = transaction.participants ?? [];

    if (participants.length === 0) {
        return '—';
    }

    const splitType = participants[0]?.split_type;

    if (splitType === 'equal') {
        const heads = participants.reduce(
            (total, participant) =>
                total + Math.max(1, participant.share_count ?? 1),
            0,
        );

        return t('economy.index.splitEqualCount', { count: heads });
    }

    if (splitType === 'percentage') {
        return participants
            .map((participant) => `${participant.percentage ?? 0}%`)
            .join(' / ');
    }

    if (splitType === 'mixed') {
        return t('economy.index.splitMixedShort');
    }

    return t('economy.index.splitFixedShort');
}

function householdType(transaction: EconomyTransaction): {
    label: string;
    variant: 'accent' | 'secondary';
    private: boolean;
    income: boolean;
} {
    if (transaction.type === 'income') {
        return {
            label: t('economy.index.chips.income'),
            variant: 'accent',
            private: false,
            income: true,
        };
    }

    if (transaction.scope === 'shared') {
        return {
            label: t('economy.index.chips.sharedHousehold'),
            variant: 'accent',
            private: false,
            income: false,
        };
    }

    if (transaction.household_id) {
        return {
            label: t('economy.index.chips.privateHousehold'),
            variant: 'secondary',
            private: true,
            income: false,
        };
    }

    return {
        label: t('economy.index.chips.private'),
        variant: 'secondary',
        private: true,
        income: false,
    };
}

function personalTypeLabel(transaction: EconomyTransaction): string {
    if (transaction.scope === 'shared') {
        const household =
            transaction.origin ??
            props.householdName ??
            t('economy.index.tabs.household');

        return t('economy.index.chips.householdSuffix', { household });
    }

    if (transaction.household_id) {
        const household =
            transaction.origin ??
            props.householdName ??
            t('economy.index.tabs.household');

        return t('economy.index.chips.privateHouseholdSuffix', { household });
    }

    return t('economy.index.chips.private');
}

function contactRelationLabel(transaction: EconomyTransaction): string | null {
    if (!transaction.contact || !transaction.contact_relation) {
        return null;
    }

    if (transaction.contact_relation === 'invitation') {
        return t('economy.index.chips.contactInvitation', {
            name: transaction.contact.display_name,
        });
    }

    const status =
        transaction.reimbursement_status === 'paid'
            ? t('economy.index.chips.paid')
            : t('economy.index.pending');

    return t('economy.index.chips.contactShared', {
        name: transaction.contact.display_name,
        status,
    });
}

function contactRelationVariant(
    transaction: EconomyTransaction,
): 'accent' | 'secondary' {
    if (
        transaction.contact_relation === 'shared' &&
        transaction.reimbursement_status !== 'paid'
    ) {
        return 'accent';
    }

    return 'secondary';
}

function routeFor(
    kind: 'show' | 'edit',
    transaction: EconomyTransaction,
): string {
    const householdId = transaction.household_id ?? props.householdId;

    if (householdId) {
        return (kind === 'show' ? householdShow : householdEdit)({
            household: householdId,
            transaction: transaction.id,
        }).url;
    }

    return (kind === 'show' ? privateShow : privateEdit)(transaction.id).url;
}

function canModify(transaction: EconomyTransaction): boolean {
    if (isSettled(transaction)) {
        return false;
    }

    if (transaction.created_by.id !== String(page.props.auth.user.id)) {
        return false;
    }

    const permission = transaction.household_id
        ? 'households.economy.edit'
        : 'economy.me.edit';

    return (page.props.auth.permissions ?? []).includes(permission);
}

function amountWithSign(
    transaction: EconomyTransaction,
    minor: number,
): string {
    const sign = transaction.type === 'income' ? '+' : '−';

    return `${sign}${formatMoney(minor, transaction.currency)}`;
}

function personalAmount(transaction: EconomyTransaction): string {
    const minor = personalShareMinor(transaction);
    const prefix = transaction.type === 'income' ? '+' : '';

    return `${prefix}${formatMoney(minor, transaction.currency)}`;
}

function goToPage(target: number): void {
    if (
        !props.pagination ||
        target < 1 ||
        target > props.pagination.last_page ||
        !props.indexUrl
    ) {
        return;
    }

    router.get(
        props.indexUrl,
        { ...props.filters, page: target },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <section class="overflow-hidden rounded-lg border border-border bg-card">
        <div
            class="flex items-center justify-between gap-3 border-b border-border px-5 py-4"
        >
            <h2 class="font-title text-title-md text-foreground">
                {{ title }}
            </h2>
            <span
                v-if="subtitle"
                class="font-caption text-caption text-muted-foreground"
            >
                {{ subtitle }}
            </span>
        </div>

        <Empty v-if="transactions.length === 0" variant="inset" class="m-5">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Receipt aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle>{{ emptyTitle }}</EmptyTitle>
                <EmptyDescription>
                    {{ t('economy.index.noMovementsHint') }}
                </EmptyDescription>
            </EmptyHeader>
        </Empty>

        <template v-else>
            <Table v-if="variant === 'household'">
                <TableHeader>
                    <TableRow
                        class="border-b border-border bg-secondary hover:bg-secondary"
                    >
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.index.movement') }}
                        </TableHead>
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.index.placeAccount') }}
                        </TableHead>
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.index.splitContact') }}
                        </TableHead>
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.ui.date') }}
                        </TableHead>
                        <TableHead
                            class="px-5 py-3 text-right font-label text-label-md"
                        >
                            {{ t('economy.transaction.amount') }}
                        </TableHead>
                        <TableHead
                            class="px-5 py-3 text-right font-label text-label-md"
                        >
                            {{ t('economy.index.action') }}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody class="divide-y divide-border">
                    <TableRow
                        v-for="transaction in transactions"
                        :key="transaction.id"
                    >
                        <TableCell class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ transaction.title }}
                                </span>
                                <Badge
                                    :variant="
                                        householdType(transaction).variant
                                    "
                                >
                                    <Lock
                                        v-if="
                                            householdType(transaction).private
                                        "
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    {{ householdType(transaction).label }}
                                </Badge>
                                <Badge
                                    v-if="isCommonAccount(transaction)"
                                    variant="secondary"
                                >
                                    <Landmark
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    {{ t('economy.index.chips.commonAccount') }}
                                </Badge>
                                <template v-if="transaction.scope === 'shared'">
                                    <Badge
                                        v-if="isSettled(transaction)"
                                        variant="secondary"
                                        class="border-transparent bg-muted text-muted-foreground"
                                    >
                                        {{
                                            t('economy.index.chips.settled', {
                                                date: formatShortDate(
                                                    transaction.settled_at,
                                                ),
                                            })
                                        }}
                                    </Badge>
                                    <Badge
                                        v-else-if="
                                            transaction.payment_status ===
                                            'pending'
                                        "
                                        variant="secondary"
                                        class="text-warning-foreground"
                                    >
                                        {{
                                            t(
                                                'economy.index.chips.paymentPending',
                                            )
                                        }}
                                    </Badge>
                                    <Badge
                                        v-else
                                        variant="secondary"
                                        class="text-primary"
                                    >
                                        {{ t('economy.index.chips.paid') }}
                                    </Badge>
                                </template>
                                <Badge
                                    v-if="
                                        transaction.recurrence_frequency ||
                                        transaction.recurrence_parent_id
                                    "
                                    variant="secondary"
                                >
                                    {{ t('economy.index.chips.recurring') }}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell class="px-5 py-3.5 text-muted-foreground">
                            {{ householdPlaceAccount(transaction) }}
                        </TableCell>
                        <TableCell class="px-5 py-3.5 text-foreground">
                            {{ householdSplitContact(transaction) }}
                        </TableCell>
                        <TableCell
                            class="px-5 py-3.5 text-muted-foreground tabular-nums"
                        >
                            {{ formatDate(transaction.occurred_at) }}
                        </TableCell>
                        <TableCell
                            class="px-5 py-3.5 text-right font-label text-label-md tabular-nums"
                            :class="
                                transaction.type === 'income'
                                    ? 'text-primary'
                                    : 'text-foreground'
                            "
                        >
                            {{
                                amountWithSign(
                                    transaction,
                                    amountMinor(transaction),
                                )
                            }}
                        </TableCell>
                        <TableCell class="px-5 py-3.5 text-right">
                            <Link
                                v-if="canModify(transaction)"
                                :href="routeFor('edit', transaction)"
                                class="font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('economy.ui.edit') }}
                            </Link>
                            <Link
                                v-else
                                :href="routeFor('show', transaction)"
                                class="font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('economy.ui.view') }}
                            </Link>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <Table v-else>
                <TableHeader>
                    <TableRow
                        class="border-b border-border bg-secondary hover:bg-secondary"
                    >
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.index.movement') }}
                        </TableHead>
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.index.movementTypeContact') }}
                        </TableHead>
                        <TableHead class="px-5 py-3 font-label text-label-md">
                            {{ t('economy.ui.date') }}
                        </TableHead>
                        <TableHead
                            class="px-5 py-3 text-right font-label text-label-md"
                        >
                            {{ t('economy.index.yourAmount') }}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody class="divide-y divide-border">
                    <TableRow
                        v-for="transaction in transactions"
                        :key="transaction.id"
                    >
                        <TableCell
                            class="px-5 py-3.5 font-label text-label-md text-foreground"
                        >
                            <Link
                                :href="routeFor('show', transaction)"
                                class="hover:text-primary hover:underline"
                            >
                                {{ transaction.title }}
                            </Link>
                        </TableCell>
                        <TableCell class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Badge
                                    v-if="transaction.type === 'income'"
                                    variant="accent"
                                >
                                    {{ t('economy.index.chips.income') }}
                                </Badge>
                                <Badge
                                    :variant="
                                        transaction.scope === 'shared'
                                            ? 'accent'
                                            : 'secondary'
                                    "
                                >
                                    {{ personalTypeLabel(transaction) }}
                                </Badge>
                                <Badge
                                    v-if="contactRelationLabel(transaction)"
                                    :variant="
                                        contactRelationVariant(transaction)
                                    "
                                    :class="
                                        transaction.contact_relation ===
                                            'shared' &&
                                        transaction.reimbursement_status ===
                                            'paid'
                                            ? 'text-muted-foreground'
                                            : ''
                                    "
                                >
                                    {{ contactRelationLabel(transaction) }}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell
                            class="px-5 py-3.5 text-muted-foreground tabular-nums"
                        >
                            {{ formatDate(transaction.occurred_at) }}
                        </TableCell>
                        <TableCell
                            class="px-5 py-3.5 text-right font-label text-label-md text-foreground tabular-nums"
                        >
                            {{ personalAmount(transaction) }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <div
                v-if="pagination && pagination.last_page > 1"
                class="flex items-center justify-between gap-3 border-t border-border px-5 py-3"
            >
                <span
                    class="font-caption text-caption text-muted-foreground tabular-nums"
                >
                    {{
                        t('common.pagination.page', {
                            current: pagination.current_page,
                            last: pagination.last_page,
                        })
                    }}
                </span>
                <div class="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="xs"
                        :disabled="pagination.current_page <= 1"
                        @click="goToPage(pagination.current_page - 1)"
                    >
                        {{ t('common.pagination.previous') }}
                    </Button>
                    <Button
                        variant="outline"
                        size="xs"
                        :disabled="
                            pagination.current_page >= pagination.last_page
                        "
                        @click="goToPage(pagination.current_page + 1)"
                    >
                        {{ t('common.pagination.next') }}
                    </Button>
                </div>
            </div>
        </template>
    </section>
</template>
