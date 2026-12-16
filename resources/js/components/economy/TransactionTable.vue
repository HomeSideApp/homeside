<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Pencil, Receipt, Trash2 } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import DataTable from '@/components/DataTable.vue';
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
import { Card } from '@/components/ui/card';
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
import {
    destroy as privateDestroy,
    edit as privateEdit,
    index as privateIndex,
    show as privateShow,
} from '@/routes/economy/me';
import {
    destroy as householdDestroy,
    edit as householdEdit,
    index as householdIndex,
    show as householdShow,
} from '@/routes/households/economy';
import type { PaginationMeta } from '@/types';
import type { EconomyTransaction } from './types';

const props = withDefaults(
    defineProps<{
        transactions: EconomyTransaction[];
        pagination: PaginationMeta;
        filters: Record<string, string | number | undefined>;
        householdId?: string | null;
        showOrigin?: boolean;
        mode?: 'default' | 'recent';
    }>(),
    {
        mode: 'default',
    },
);
const { t, locale } = useI18n();
const page = usePage();

const selected = ref<EconomyTransaction | null>(null);
const indexUrl = props.householdId
    ? householdIndex.url(props.householdId)
    : privateIndex.url();
const columnHelper = createColumnHelper<any, EconomyTransaction>();
const routeFor = (
    kind: 'show' | 'edit',
    transaction: EconomyTransaction,
): string => {
    const householdId = props.householdId ?? transaction.household_id;

    if (householdId) {
        return (kind === 'show' ? householdShow : householdEdit)({
            household: householdId,
            transaction: transaction.id,
        }).url;
    }

    return (kind === 'show' ? privateShow : privateEdit)(transaction.id).url;
};
const canModify = (transaction: EconomyTransaction): boolean => {
    const permission =
        (props.householdId ?? transaction.household_id)
            ? 'households.economy.edit'
            : 'economy.me.edit';

    return (
        transaction.created_by.id === String(page.props.auth.user.id) &&
        page.props.auth.permissions.includes(permission)
    );
};

const columns: ColumnDef<any, EconomyTransaction, any>[] = [
    columnHelper.accessor('title', {
        header: t('economy.transaction.title'),
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap items-center gap-2' }, [
                h('span', { class: 'font-medium' }, row.original.title),
                row.original.recurrence_frequency
                    ? h(Badge, { variant: 'outline' }, () =>
                          t('economy.recurrence.sourceBadge'),
                      )
                    : row.original.recurrence_parent_id
                      ? h(Badge, { variant: 'outline' }, () =>
                            t('economy.recurrence.occurrenceBadge'),
                        )
                      : null,
            ]),
    }),
    columnHelper.accessor('amount', {
        header: t('economy.transaction.amount'),
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-mono' },
                `${row.original.type === 'expense' ? '−' : '+'}${row.original.amount} ${row.original.currency}`,
            ),
    }),
    columnHelper.accessor('type', {
        header: t('economy.ui.type'),
        cell: ({ row }) =>
            h(
                Badge,
                {
                    variant:
                        row.original.type === 'expense'
                            ? 'destructive'
                            : 'default',
                },
                () =>
                    row.original.type === 'expense'
                        ? t('economy.transaction.typeExpense')
                        : t('economy.transaction.typeIncome'),
            ),
    }),
    columnHelper.accessor('scope', {
        header: t('economy.ui.scope'),
        cell: ({ row }) =>
            h(Badge, { variant: 'secondary' }, () =>
                row.original.scope === 'shared'
                    ? t('economy.transaction.shared')
                    : t('economy.transaction.personal'),
            ),
    }),
    columnHelper.accessor('created_by.name', {
        header: t('economy.ui.person'),
        cell: ({ row }) => row.original.created_by.name,
    }),
    ...(props.showOrigin
        ? [
              columnHelper.accessor('origin', {
                  header: t('economy.ui.origin'),
                  cell: ({ row }) =>
                      row.original.origin ?? t('economy.ui.private'),
              }),
          ]
        : []),
    columnHelper.accessor('occurred_at', {
        header: t('economy.ui.date'),
        cell: ({ row }) =>
            row.original.occurred_at
                ? new Date(row.original.occurred_at).toLocaleDateString()
                : '—',
    }),
    columnHelper.display({
        id: 'actions',
        header: t('economy.ui.actions'),
        cell: ({ row }) => {
            const transaction = row.original;
            const actions = [
                h(Link, { href: routeFor('show', transaction) }, () =>
                    h(Button, { variant: 'ghost', size: 'icon' }, () => [
                        h(Eye),
                        h('span', { class: 'sr-only' }, t('economy.ui.view')),
                    ]),
                ),
            ];

            if (canModify(transaction)) {
                actions.push(
                    h(Link, { href: routeFor('edit', transaction) }, () =>
                        h(Button, { variant: 'ghost', size: 'icon' }, () => [
                            h(Pencil),
                            h(
                                'span',
                                { class: 'sr-only' },
                                t('economy.ui.edit'),
                            ),
                        ]),
                    ),
                    h(
                        Button,
                        {
                            variant: 'ghost',
                            size: 'icon',
                            onClick: () => {
                                selected.value = transaction;
                            },
                        },
                        () => [
                            h(Trash2),
                            h(
                                'span',
                                { class: 'sr-only' },
                                t('economy.ui.delete'),
                            ),
                        ],
                    ),
                );
            }

            return h('div', { class: 'flex justify-end gap-1' }, actions);
        },
    }),
];

function formatTransactionDate(transaction: EconomyTransaction): string {
    if (!transaction.occurred_at) {
        return '—';
    }

    return new Intl.DateTimeFormat(String(locale.value), {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(transaction.occurred_at));
}

function transactionBadge(
    transaction: EconomyTransaction,
): { label: string; variant: 'secondary' | 'accent' } | null {
    if (transaction.recurrence_frequency) {
        return {
            label: t('economy.recurrence.sourceBadge'),
            variant: 'secondary',
        };
    }

    if (transaction.recurrence_parent_id) {
        return {
            label: t('economy.recurrence.occurrenceBadge'),
            variant: 'secondary',
        };
    }

    if (transaction.type === 'income') {
        return {
            label: t('economy.transaction.typeIncome'),
            variant: 'accent',
        };
    }

    return null;
}

function placeContext(transaction: EconomyTransaction): string {
    if (props.showOrigin) {
        return (
            transaction.origin ??
            (transaction.place
                ? `${transaction.place} · ${t('economy.ui.private')}`
                : t('economy.ui.private'))
        );
    }

    const context =
        transaction.scope === 'shared'
            ? t('economy.index.joint')
            : t('economy.transaction.personal');

    return transaction.place ? `${transaction.place} · ${context}` : context;
}

function splitContactLabel(transaction: EconomyTransaction): string {
    return transaction.contact?.display_name ?? transaction.created_by.name;
}

function amountLabel(transaction: EconomyTransaction): string {
    return `${transaction.type === 'income' ? '+' : '−'}${transaction.amount} ${transaction.currency}`;
}

function goToPage(page: number): void {
    if (page < 1 || page > props.pagination.last_page) {
        return;
    }

    router.get(
        indexUrl,
        { page },
        { preserveState: true, preserveScroll: true },
    );
}

function destroyTransaction(): void {
    if (!selected.value) {
        return;
    }

    const householdId = props.householdId ?? selected.value.household_id;
    const url = householdId
        ? householdDestroy({
              household: householdId,
              transaction: selected.value.id,
          }).url
        : privateDestroy(selected.value.id).url;
    router.delete(url, {
        onFinish: () => {
            selected.value = null;
        },
    });
}
</script>

<template>
    <template v-if="mode !== 'recent'">
        <DataTable
            :columns="columns"
            :data="transactions"
            :pagination="pagination"
            :filters="filters"
            :search-placeholder="t('economy.ui.search')"
            :route-url="indexUrl"
        >
            <template #filters><slot name="filters" /></template>
        </DataTable>
        <AlertDialog
            :open="selected !== null"
            @update:open="!$event && (selected = null)"
        >
            <AlertDialogContent
                ><AlertDialogHeader
                    ><AlertDialogTitle>{{
                        t('economy.ui.deleteTransactionTitle')
                    }}</AlertDialogTitle
                    ><AlertDialogDescription>{{
                        t('economy.ui.deleteTransactionDescription', {
                            title: selected?.title,
                        })
                    }}</AlertDialogDescription></AlertDialogHeader
                ><AlertDialogFooter
                    ><AlertDialogCancel>{{
                        t('economy.ui.cancel')
                    }}</AlertDialogCancel
                    ><AlertDialogAction @click="destroyTransaction">{{
                        t('economy.ui.delete')
                    }}</AlertDialogAction></AlertDialogFooter
                ></AlertDialogContent
            >
        </AlertDialog>
    </template>

    <Card v-else class="gap-0 overflow-hidden py-0">
        <div class="border-b border-border px-5 py-4">
            <h2 class="font-title text-title-md text-foreground">
                {{ t('economy.index.recentMovements') }}
            </h2>
        </div>

        <Empty v-if="transactions.length === 0" variant="inset" class="m-5">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Receipt aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle>{{ t('economy.transaction.none') }}</EmptyTitle>
                <EmptyDescription>
                    {{ t('economy.index.noMovementsHint') }}
                </EmptyDescription>
            </EmptyHeader>
        </Empty>

        <template v-else>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{{ t('economy.index.movement') }}</TableHead>
                        <TableHead>{{
                            t('economy.index.placeAccount')
                        }}</TableHead>
                        <TableHead>{{
                            t('economy.index.splitContact')
                        }}</TableHead>
                        <TableHead>{{ t('economy.ui.date') }}</TableHead>
                        <TableHead class="text-right">{{
                            t('economy.transaction.amount')
                        }}</TableHead>
                        <TableHead class="text-right">{{
                            t('economy.ui.actions')
                        }}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="transaction in transactions"
                        :key="transaction.id"
                    >
                        <TableCell>
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ transaction.title }}
                                </span>
                                <Badge
                                    v-if="transactionBadge(transaction)"
                                    :variant="
                                        transactionBadge(transaction)?.variant
                                    "
                                >
                                    {{ transactionBadge(transaction)?.label }}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ placeContext(transaction) }}
                        </TableCell>
                        <TableCell
                            class="font-body text-body-sm text-foreground"
                        >
                            {{ splitContactLabel(transaction) }}
                        </TableCell>
                        <TableCell
                            class="font-body text-body-sm text-muted-foreground tabular-nums"
                        >
                            {{ formatTransactionDate(transaction) }}
                        </TableCell>
                        <TableCell
                            class="text-right font-label text-label-md tabular-nums"
                            :class="
                                transaction.type === 'income'
                                    ? 'text-primary'
                                    : 'text-foreground'
                            "
                        >
                            {{ amountLabel(transaction) }}
                        </TableCell>
                        <TableCell class="text-right">
                            <Link
                                v-if="canModify(transaction)"
                                :href="routeFor('edit', transaction)"
                                class="font-label text-label-md text-primary hover:underline"
                            >
                                {{ t('economy.ui.edit') }}
                            </Link>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <div
                v-if="pagination.last_page > 1"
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
    </Card>
</template>
