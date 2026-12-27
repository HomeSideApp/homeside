<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    ClipboardList,
    HandHeart,
    Package,
    Plus,
    Undo2,
} from '@lucide/vue';
import { computed, onMounted, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import LoanCreateModal from '@/components/inventory/LoanCreateModal.vue';
import LoanReturnModal from '@/components/inventory/LoanReturnModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    formatDate,
    formatQuantity,
    inventoryItemUrl,
    inventoryLoansUrl,
    inventoryUrl,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryHousehold,
    InventoryItem,
    InventoryLoan,
    InventoryLoanStats,
    InventoryPersonalContact,
} from '@/types';

const props = defineProps<{
    household: InventoryHousehold;
    active_loans: InventoryLoan[];
    recent_returns: InventoryLoan[];
    loanable_items: InventoryItem[];
    contacts: InventoryPersonalContact[];
    stats: InventoryLoanStats;
    can: InventoryCan;
}>();

const { t, locale } = useI18n();
const page = usePage();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: t('sidebar.inventory'),
                href: inventoryUrl(props.household.id),
            },
            {
                title: t('inventory.loans.title'),
                href: inventoryLoansUrl(props.household.id),
            },
        ],
    });
});

const createOpen = ref(false);
const preselectItemId = ref<string | null>(null);
const returnOpen = ref(false);
const returnLoan = ref<InventoryLoan | null>(null);

const inventoryUrlValue = computed(() => inventoryUrl(props.household.id));

onMounted(() => {
    const query = page.url.split('?')[1] ?? '';
    const params = new URLSearchParams(query);
    const itemId = params.get('item');
    const wantsNew = params.get('new') === '1';

    if (itemId || wantsNew) {
        preselectItemId.value = itemId;
        createOpen.value = true;
    }
});

function openCreate(): void {
    preselectItemId.value = null;
    createOpen.value = true;
}

function openReturn(loan: InventoryLoan): void {
    returnLoan.value = loan;
    returnOpen.value = true;
}

function borrowerName(loan: InventoryLoan): string {
    return loan.contact?.display_name ?? loan.borrower_name;
}

function itemLink(loan: InventoryLoan): string {
    return loan.item
        ? inventoryItemUrl(props.household.id, loan.item.id)
        : inventoryUrl(props.household.id);
}

function quantityLabel(loan: InventoryLoan): string {
    const unit = loan.item?.unit_label ?? '';

    return `${formatQuantity(loan.remaining_quantity)} ${unit}`.trim();
}
</script>

<template>
    <Head :title="t('inventory.loans.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:px-8"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 flex-col gap-1">
                    <Link
                        :href="inventoryUrlValue"
                        class="inline-flex w-fit items-center gap-1 font-caption text-caption text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft class="size-3.5" aria-hidden="true" />
                        {{ t('inventory.loans.back') }}
                    </Link>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('inventory.loans.title') }}
                    </h1>
                    <p class="font-body text-body-sm text-muted-foreground">
                        {{ t('inventory.loans.subtitle') }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="inventoryUrlValue">
                            {{ t('inventory.loans.viewInventory') }}
                        </Link>
                    </Button>
                    <Button
                        v-if="can.manage_loans"
                        type="button"
                        size="sm"
                        data-test="loan-new"
                        @click="openCreate"
                    >
                        <Plus aria-hidden="true" />
                        {{ t('inventory.loans.create.button') }}
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.loans.kpis.active') }}
                    </span>
                    <span
                        class="font-headline text-headline-lg text-foreground"
                    >
                        {{ stats.active_count }}
                    </span>
                    <span
                        v-if="stats.overdue_count > 0"
                        class="font-caption text-caption text-destructive"
                    >
                        {{
                            t('inventory.loans.kpis.overdueSub', {
                                count: stats.overdue_count,
                            })
                        }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.loans.kpis.returnsWeek') }}
                    </span>
                    <span
                        class="font-headline text-headline-lg text-foreground"
                    >
                        {{ stats.returns_this_week }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.loans.kpis.completed') }}
                    </span>
                    <span
                        class="font-headline text-headline-lg text-foreground"
                    >
                        {{ stats.completed_count }}
                    </span>
                </div>
            </div>
        </header>

        <div class="flex flex-col gap-6 px-4 py-6 sm:px-8">
            <section class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('inventory.loans.active.title') }}
                    </h2>
                    <span
                        class="rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground"
                    >
                        {{
                            t('inventory.loans.active.count', {
                                count: active_loans.length,
                            })
                        }}
                    </span>
                </div>

                <p
                    v-if="active_loans.length === 0"
                    class="rounded-lg border border-border bg-card px-4 py-8 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('inventory.loans.active.empty') }}
                </p>

                <div
                    v-else
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3"
                >
                    <article
                        v-for="loan in active_loans"
                        :key="loan.id"
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                        data-test="loan-card"
                    >
                        <div class="flex items-start gap-3">
                            <img
                                v-if="loan.item?.thumbnail_url"
                                :src="loan.item.thumbnail_url"
                                :alt="loan.item?.name ?? ''"
                                class="size-12 shrink-0 rounded-md border border-border object-cover"
                            />
                            <span
                                v-else
                                class="flex size-12 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                            >
                                <Package class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Badge variant="secondary">
                                        {{ loan.status_label }}
                                    </Badge>
                                    <Badge
                                        v-if="loan.is_overdue"
                                        variant="destructive"
                                    >
                                        {{
                                            t('inventory.loans.active.overdue')
                                        }}
                                    </Badge>
                                    <Badge
                                        v-if="loan.is_partially_returned"
                                        variant="outline"
                                    >
                                        {{
                                            t('inventory.loans.active.partial')
                                        }}
                                    </Badge>
                                </div>
                                <p
                                    class="mt-1 truncate font-label text-label-md text-foreground"
                                >
                                    {{ loan.item?.name }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ quantityLabel(loan) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1">
                            <p class="font-label text-label-md text-foreground">
                                {{ borrowerName(loan) }}
                            </p>
                            <p
                                class="flex flex-wrap items-center gap-1 font-caption text-caption text-muted-foreground"
                            >
                                <CalendarClock
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                {{
                                    t('inventory.loans.active.since', {
                                        date: formatDate(
                                            loan.loaned_at,
                                            locale,
                                        ),
                                    })
                                }}
                                <template v-if="loan.expected_return_at">
                                    ·
                                    {{
                                        t(
                                            'inventory.loans.active.expectedReturn',
                                            {
                                                date: formatDate(
                                                    loan.expected_return_at,
                                                    locale,
                                                ),
                                            },
                                        )
                                    }}
                                </template>
                            </p>
                        </div>

                        <div class="mt-auto flex flex-wrap items-center gap-2">
                            <Button variant="outline" size="xs" as-child>
                                <Link :href="itemLink(loan)">
                                    {{ t('inventory.loans.active.viewItem') }}
                                </Link>
                            </Button>
                            <Button
                                v-if="can.manage_loans"
                                type="button"
                                size="xs"
                                data-test="loan-return"
                                @click="openReturn(loan)"
                            >
                                <Undo2 aria-hidden="true" />
                                {{ t('inventory.loans.active.registerReturn') }}
                            </Button>
                        </div>
                    </article>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <div class="flex items-center gap-2">
                    <HandHeart
                        class="size-5 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('inventory.loans.history.title') }}
                    </h2>
                </div>

                <p
                    v-if="recent_returns.length === 0"
                    class="rounded-lg border border-border bg-card px-4 py-8 text-center font-body text-body-sm text-muted-foreground"
                >
                    {{ t('inventory.loans.history.empty') }}
                </p>

                <div
                    v-else
                    class="overflow-hidden rounded-lg border border-border bg-card"
                >
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>
                                    {{ t('inventory.loans.history.item') }}
                                </TableHead>
                                <TableHead>
                                    {{ t('inventory.loans.history.person') }}
                                </TableHead>
                                <TableHead>
                                    {{ t('inventory.loans.history.loaned') }}
                                </TableHead>
                                <TableHead>
                                    {{ t('inventory.loans.history.returned') }}
                                </TableHead>
                                <TableHead>
                                    {{ t('inventory.loans.history.status') }}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="loan in recent_returns"
                                :key="loan.id"
                            >
                                <TableCell>
                                    <Link
                                        :href="itemLink(loan)"
                                        class="font-label text-label-md text-foreground hover:underline"
                                    >
                                        {{ loan.item?.name }}
                                    </Link>
                                </TableCell>
                                <TableCell>
                                    <div class="flex items-center gap-2">
                                        <ClipboardList
                                            class="size-3.5 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        {{ borrowerName(loan) }}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {{ formatDate(loan.loaned_at, locale) }}
                                </TableCell>
                                <TableCell>
                                    {{ formatDate(loan.returned_at, locale) }}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="secondary">
                                        {{ loan.status_label }}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </section>
        </div>

        <LoanCreateModal
            v-model:open="createOpen"
            :household-id="household.id"
            :loanable-items="loanable_items"
            :contacts="contacts"
            :preselect-item-id="preselectItemId"
        />

        <LoanReturnModal
            v-model:open="returnOpen"
            :household-id="household.id"
            :loan="returnLoan"
        />
    </div>
</template>
