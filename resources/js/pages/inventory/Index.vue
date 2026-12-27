<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    Archive,
    Boxes,
    HandCoins,
    LayoutGrid,
    List,
    Package,
    Plus,
    QrCode,
    Search,
    ShieldCheck,
    TriangleAlert,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ArchiveItemModal from '@/components/inventory/ArchiveItemModal.vue';
import BulkMoveItemsModal from '@/components/inventory/BulkMoveItemsModal.vue';
import ItemCard from '@/components/inventory/ItemCard.vue';
import ItemStatusBadges from '@/components/inventory/ItemStatusBadges.vue';
import LocationFormModal from '@/components/inventory/LocationFormModal.vue';
import LocationMoveModal from '@/components/inventory/LocationMoveModal.vue';
import LocationTree from '@/components/inventory/LocationTree.vue';
import MoveItemModal from '@/components/inventory/MoveItemModal.vue';
import QrScannerModal from '@/components/inventory/QrScannerModal.vue';
import SelectedLocationPanel from '@/components/inventory/SelectedLocationPanel.vue';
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
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    formatQuantity,
    inventoryItemUrl,
    inventoryLoansUrl,
    inventoryUrl,
    numberOf,
    postInventoryWebAction,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryFilters,
    InventoryHousehold,
    InventoryItem,
    InventoryItemsPayload,
    InventoryLocation,
    InventoryLocationDetail,
    InventoryStats,
} from '@/types';

const props = defineProps<{
    household: InventoryHousehold;
    tree: InventoryLocation[];
    selected_location: InventoryLocationDetail | null;
    locations: InventoryLocation[];
    categories: InventoryCategory[];
    items: InventoryItemsPayload;
    filters: InventoryFilters;
    stats: InventoryStats;
    can: InventoryCan;
}>();

const { t } = useI18n();
const page = usePage();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: t('sidebar.inventory'),
                href: inventoryUrl(props.household.id),
            },
        ],
    });
});

const scanError = computed(
    () =>
        (page.props.errors as Record<string, string> | undefined)?.code ?? null,
);

const view = ref<'cards' | 'table'>('cards');
const search = ref(props.filters.search);
const selectedIds = ref<string[]>([]);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let suppressSearchWatch = false;

const scannerOpen = ref(false);
const locationFormOpen = ref(false);
const locationFormParentId = ref<string | null>(null);
const moveLocationOpen = ref(false);
const moveLocationTarget = ref<InventoryLocation | null>(null);
const archiveOpen = ref(false);
const archiveTarget = ref<InventoryItem | null>(null);
const moveItemOpen = ref(false);
const moveItemTarget = ref<InventoryItem | null>(null);
const bulkMoveOpen = ref(false);
const bulkArchiveOpen = ref(false);
const bulkArchiving = ref(false);
const bulkArchiveError = ref<string | null>(null);

watch(
    scanError,
    (error) => {
        if (error) {
            scannerOpen.value = true;
        }
    },
    { immediate: true },
);

watch(
    () => props.filters.search,
    (value) => {
        if (value !== search.value) {
            search.value = value;
        }
    },
);

watch(search, (value) => {
    if (suppressSearchWatch) {
        suppressSearchWatch = false;

        return;
    }

    if (value === props.filters.search) {
        return;
    }

    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters({ search: value.trim() || undefined, page: undefined });
    }, 300);
});

watch(
    () => props.items.data.map((item) => item.id).join(','),
    () => {
        const available = new Set(props.items.data.map((item) => item.id));
        selectedIds.value = selectedIds.value.filter((id) => available.has(id));
    },
);

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});

type FilterOverrides = Partial<InventoryFilters> & {
    page?: number | string | undefined;
};

function applyFilters(overrides: FilterOverrides = {}): void {
    const merged: Partial<InventoryFilters> & { page?: number | string } = {
        ...props.filters,
        ...overrides,
    };
    const query: Record<string, string> = {};

    if (merged.search) {
        query.search = String(merged.search);
    }

    if (merged.category_id) {
        query.category_id = String(merged.category_id);
    }

    if (merged.state && merged.state !== 'active') {
        query.state = String(merged.state);
    }

    if (merged.condition) {
        query.condition = String(merged.condition);
    }

    if (merged.location_id) {
        query.location_id = String(merged.location_id);
    }

    if (merged.borrowed !== null && merged.borrowed !== undefined) {
        query.borrowed = merged.borrowed ? '1' : '0';
    }

    if (merged.out_of_service !== null && merged.out_of_service !== undefined) {
        query.out_of_service = merged.out_of_service ? '1' : '0';
    }

    if (merged.sort && merged.sort !== 'created_at') {
        query.sort = String(merged.sort);
    }

    if (merged.direction && merged.direction !== 'desc') {
        query.direction = String(merged.direction);
    }

    if (merged.per_page && merged.per_page !== 15) {
        query.per_page = String(merged.per_page);
    }

    if (merged.page) {
        query.page = String(merged.page);
    }

    router.get(inventoryUrl(props.household.id), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function selectLocation(location: InventoryLocation | null): void {
    selectedIds.value = [];
    const locationId =
        location === null || location.type === 'home' ? undefined : location.id;

    applyFilters({ location_id: locationId ?? undefined, page: undefined });
}

const categoryValue = computed(() => props.filters.category_id ?? '__all__');
const stateValue = computed(() => props.filters.state);

const stateOptions = [
    { value: 'active', key: 'inventory.index.filters.allStates' },
    { value: 'warranty_active', key: 'inventory.index.filters.warrantyActive' },
    { value: 'warranty_soon', key: 'inventory.index.filters.warrantySoon' },
    {
        value: 'warranty_expired',
        key: 'inventory.index.filters.warrantyExpired',
    },
    {
        value: 'maintenance_due',
        key: 'inventory.index.filters.maintenanceDue',
    },
    {
        value: 'maintenance_overdue',
        key: 'inventory.index.filters.maintenanceOverdue',
    },
    { value: 'incidents', key: 'inventory.index.filters.incidents' },
    { value: 'low_stock', key: 'inventory.index.filters.lowStock' },
    { value: 'out_of_service', key: 'inventory.index.filters.outOfService' },
    { value: 'borrowed', key: 'inventory.index.filters.borrowed' },
];

function changeCategory(value: unknown): void {
    const category = String(value);

    applyFilters({
        category_id: category === '__all__' ? undefined : category,
        page: undefined,
    });
}

function changeState(value: unknown): void {
    applyFilters({
        state: String(value),
        condition: undefined,
        borrowed: undefined,
        out_of_service: undefined,
        page: undefined,
    });
}

function clearFilters(): void {
    clearTimeout(searchTimer);

    if (search.value !== '') {
        suppressSearchWatch = true;
        search.value = '';
    }

    applyFilters({
        search: undefined,
        category_id: undefined,
        state: 'active',
        condition: undefined,
        borrowed: undefined,
        out_of_service: undefined,
        page: undefined,
    });
}

const kpiCards = computed(() => [
    {
        key: 'items',
        icon: Package,
        value: props.stats.items_count,
        label: t('inventory.index.kpis.items'),
        sub: t('inventory.index.kpis.archivedSub', {
            count: props.stats.archived_items_count,
        }),
    },
    {
        key: 'locations',
        icon: Boxes,
        value: props.stats.locations_count,
        label: t('inventory.index.kpis.locations'),
        sub: t('inventory.index.kpis.boxesSub', {
            count: props.stats.boxes_count,
        }),
    },
    {
        key: 'warranties',
        icon: ShieldCheck,
        value: props.stats.warranties_maintenance_count,
        label: t('inventory.index.kpis.warranties'),
        sub: t('inventory.index.kpis.warrantiesSub', {
            expiring: props.stats.warranties_expiring_count,
            due: props.stats.maintenance_due_count,
        }),
    },
    {
        key: 'incidents',
        icon: TriangleAlert,
        value: props.stats.incidents_low_stock_count,
        label: t('inventory.index.kpis.incidents'),
        sub: t('inventory.index.kpis.incidentsSub', {
            incidents: props.stats.open_incidents_count,
            lowStock: props.stats.low_stock_count,
        }),
    },
]);

const selectedItems = computed(() =>
    props.items.data.filter((item) => selectedIds.value.includes(item.id)),
);
const selectedLabel = computed(() =>
    selectedItems.value.map((item) => item.name).join(', '),
);
const allSelected = computed(
    () =>
        props.items.data.length > 0 &&
        props.items.data.every((item) => selectedIds.value.includes(item.id)),
);

function toggleItem(itemId: string, checked: boolean): void {
    if (checked) {
        if (!selectedIds.value.includes(itemId)) {
            selectedIds.value = [...selectedIds.value, itemId];
        }

        return;
    }

    selectedIds.value = selectedIds.value.filter((id) => id !== itemId);
}

function toggleAll(checked: boolean): void {
    selectedIds.value = checked ? props.items.data.map((item) => item.id) : [];
}

function clearSelection(): void {
    selectedIds.value = [];
}

const objectsTitle = computed(() =>
    props.selected_location
        ? t('inventory.index.objectsTitle', {
              name: props.selected_location.name,
          })
        : t('inventory.index.objectsDefaultTitle'),
);

const addObjectUrl = computed(() => {
    const query =
        props.selected_location && props.selected_location.type !== 'home'
            ? `?location_id=${props.selected_location.id}`
            : '';

    return `${inventoryUrl(props.household.id, 'items/create')}${query}`;
});

function openNewLocation(parentId: string | null = null): void {
    locationFormParentId.value =
        parentId ?? props.selected_location?.id ?? null;
    locationFormOpen.value = true;
}

function openMoveLocation(location: InventoryLocation): void {
    moveLocationTarget.value = location;
    moveLocationOpen.value = true;
}

function openArchive(item: InventoryItem): void {
    archiveTarget.value = item;
    archiveOpen.value = true;
}

function openMoveItem(item: InventoryItem): void {
    moveItemTarget.value = item;
    moveItemOpen.value = true;
}

function onItemArchived(): void {
    const archivedId = archiveTarget.value?.id ?? '';
    selectedIds.value = selectedIds.value.filter((id) => id !== archivedId);
}

function onBulkMoved(): void {
    clearSelection();
}

async function confirmBulkArchive(): Promise<void> {
    if (selectedItems.value.length === 0) {
        return;
    }

    bulkArchiving.value = true;
    bulkArchiveError.value = null;
    let failed = false;

    for (const item of selectedItems.value) {
        const result = await postInventoryWebAction(
            inventoryItemUrl(props.household.id, item.id, 'archive'),
            { reason: 'other', notes: null },
        );

        if (!result.ok) {
            failed = true;
            bulkArchiveError.value =
                result.errors.form ?? t('inventory.archive.errorFallback');
            break;
        }
    }

    bulkArchiving.value = false;
    bulkArchiveOpen.value = false;

    if (!failed) {
        clearSelection();
        router.reload({
            only: ['items', 'tree', 'selected_location', 'stats'],
        });
    }
}

function goToPage(pageNumber: number): void {
    if (
        pageNumber < 1 ||
        pageNumber > props.items.meta.last_page ||
        pageNumber === props.items.meta.current_page
    ) {
        return;
    }

    applyFilters({ page: pageNumber });
}

function changePerPage(value: unknown): void {
    const perPage = Number(value);

    if (!Number.isFinite(perPage) || perPage <= 0) {
        return;
    }

    applyFilters({ per_page: perPage, page: undefined });
}
</script>

<template>
    <Head :title="t('inventory.index.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('inventory.index.title') }}
                </h1>
                <p
                    class="max-w-2xl font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('inventory.index.description') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button as-child variant="outline">
                    <Link :href="inventoryLoansUrl(household.id)">
                        <HandCoins aria-hidden="true" />
                        {{ t('sidebar.loans') }}
                    </Link>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    @click="scannerOpen = true"
                >
                    <QrCode aria-hidden="true" />
                    {{ t('inventory.index.scanQr') }}
                </Button>
                <Button
                    v-if="can.manage_locations"
                    type="button"
                    variant="outline"
                    @click="openNewLocation()"
                >
                    <Plus aria-hidden="true" />
                    {{ t('inventory.index.newLocation') }}
                </Button>
                <Button v-if="can.manage_items" as-child>
                    <Link :href="addObjectUrl">
                        <Plus aria-hidden="true" />
                        {{ t('inventory.index.addObject') }}
                    </Link>
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="kpi in kpiCards"
                    :key="kpi.key"
                    class="flex items-center gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                    >
                        <component
                            :is="kpi.icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0">
                        <p
                            class="font-headline text-headline-lg leading-none text-foreground tabular-nums"
                        >
                            {{ kpi.value }}
                        </p>
                        <p class="font-label text-label-md text-foreground">
                            {{ kpi.label }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ kpi.sub }}
                        </p>
                    </div>
                </div>
            </section>

            <section
                class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 lg:flex-row lg:items-center"
            >
                <div class="relative min-w-0 flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-10"
                        :placeholder="
                            t('inventory.index.filters.searchPlaceholder')
                        "
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Select
                        :model-value="categoryValue"
                        @update:model-value="changeCategory"
                    >
                        <SelectTrigger
                            class="w-44"
                            :aria-label="t('inventory.index.filters.category')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">
                                {{ t('inventory.index.filters.allCategories') }}
                            </SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        :model-value="stateValue"
                        @update:model-value="changeState"
                    >
                        <SelectTrigger
                            class="w-52"
                            :aria-label="
                                t('inventory.index.filters.stateLabel')
                            "
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in stateOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ t(option.key) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <div
                        class="inline-flex shrink-0 gap-1 rounded-md bg-secondary p-1"
                        role="group"
                        :aria-label="t('inventory.index.filters.viewLabel')"
                    >
                        <Button
                            type="button"
                            size="xs"
                            :variant="view === 'cards' ? 'default' : 'ghost'"
                            @click="view = 'cards'"
                        >
                            <LayoutGrid aria-hidden="true" />
                            {{ t('inventory.index.filters.cards') }}
                        </Button>
                        <Button
                            type="button"
                            size="xs"
                            :variant="view === 'table' ? 'default' : 'ghost'"
                            @click="view = 'table'"
                        >
                            <List aria-hidden="true" />
                            {{ t('inventory.index.filters.table') }}
                        </Button>
                    </div>
                </div>
            </section>

            <div class="grid gap-5 lg:grid-cols-[300px_minmax(0,1fr)]">
                <aside
                    class="h-fit rounded-lg border border-border bg-card p-4 lg:sticky lg:top-4"
                >
                    <LocationTree
                        :nodes="tree"
                        :selected-id="selected_location?.id ?? null"
                        @select="selectLocation"
                    />
                </aside>

                <div class="flex min-w-0 flex-col gap-5">
                    <SelectedLocationPanel
                        v-if="selected_location"
                        :household-id="household.id"
                        :location="selected_location"
                        :can-manage-locations="can.manage_locations"
                        @move="openMoveLocation"
                        @add-sublocation="
                            (location) => openNewLocation(location.id)
                        "
                    />

                    <section class="flex flex-col gap-3">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ objectsTitle }}
                            </h2>
                            <Button
                                v-if="can.manage_items"
                                as-child
                                variant="outline"
                                size="sm"
                            >
                                <Link :href="addObjectUrl">
                                    <Plus aria-hidden="true" />
                                    {{ t('inventory.index.addObjectHere') }}
                                </Link>
                            </Button>
                        </div>

                        <div
                            v-if="selectedItems.length > 0"
                            class="flex flex-wrap items-center gap-3 rounded-lg border border-primary/40 bg-secondary/60 px-4 py-3"
                        >
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{
                                    t('inventory.index.selection.count', {
                                        count: selectedItems.length,
                                    })
                                }}
                            </span>
                            <span
                                class="min-w-0 flex-1 truncate font-caption text-caption text-muted-foreground"
                                :title="selectedLabel"
                            >
                                ({{ selectedLabel }})
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    @click="bulkMoveOpen = true"
                                >
                                    {{ t('inventory.index.selection.move') }}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="destructive"
                                    @click="bulkArchiveOpen = true"
                                >
                                    <Archive aria-hidden="true" />
                                    {{ t('inventory.index.selection.archive') }}
                                </Button>
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="ghost"
                                    :aria-label="
                                        t('inventory.index.selection.clear')
                                    "
                                    @click="clearSelection"
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            </div>
                        </div>

                        <Empty v-if="items.data.length === 0" variant="dashed">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Package class="size-4" />
                                </EmptyMedia>
                                <EmptyTitle>
                                    {{ t('inventory.index.empty.title') }}
                                </EmptyTitle>
                                <EmptyDescription>
                                    {{ t('inventory.index.empty.description') }}
                                </EmptyDescription>
                            </EmptyHeader>
                            <EmptyContent>
                                <div
                                    class="flex flex-wrap justify-center gap-2"
                                >
                                    <Button
                                        type="button"
                                        variant="outline"
                                        @click="clearFilters"
                                    >
                                        {{
                                            t(
                                                'inventory.index.empty.clearFilters',
                                            )
                                        }}
                                    </Button>
                                    <Button v-if="can.manage_items" as-child>
                                        <Link :href="addObjectUrl">
                                            <Plus aria-hidden="true" />
                                            {{
                                                t(
                                                    'inventory.index.empty.addObject',
                                                )
                                            }}
                                        </Link>
                                    </Button>
                                </div>
                            </EmptyContent>
                        </Empty>

                        <div
                            v-else-if="view === 'cards'"
                            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                        >
                            <ItemCard
                                v-for="item in items.data"
                                :key="item.id"
                                :item="item"
                                :household-id="household.id"
                                :can-manage="can.manage_items"
                                :selectable="can.manage_items"
                                :selected="selectedIds.includes(item.id)"
                                @toggle="toggleItem"
                                @archive="openArchive"
                                @move="openMoveItem"
                            />
                        </div>

                        <div
                            v-else
                            class="overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead
                                            v-if="can.manage_items"
                                            class="w-10"
                                        >
                                            <Checkbox
                                                :model-value="allSelected"
                                                :aria-label="
                                                    t(
                                                        'inventory.index.selection.selectAll',
                                                    )
                                                "
                                                @update:model-value="
                                                    (value) =>
                                                        toggleAll(
                                                            value === true,
                                                        )
                                                "
                                            />
                                        </TableHead>
                                        <TableHead>
                                            {{
                                                t(
                                                    'inventory.index.table.object',
                                                )
                                            }}
                                        </TableHead>
                                        <TableHead>
                                            {{
                                                t(
                                                    'inventory.index.table.location',
                                                )
                                            }}
                                        </TableHead>
                                        <TableHead>
                                            {{
                                                t(
                                                    'inventory.index.table.quantity',
                                                )
                                            }}
                                        </TableHead>
                                        <TableHead>
                                            {{
                                                t(
                                                    'inventory.index.table.status',
                                                )
                                            }}
                                        </TableHead>
                                        <TableHead class="text-right">
                                            {{
                                                t(
                                                    'inventory.index.table.actions',
                                                )
                                            }}
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="item in items.data"
                                        :key="item.id"
                                    >
                                        <TableCell
                                            v-if="can.manage_items"
                                            class="w-10"
                                        >
                                            <Checkbox
                                                :model-value="
                                                    selectedIds.includes(
                                                        item.id,
                                                    )
                                                "
                                                :aria-label="item.name"
                                                @update:model-value="
                                                    (value) =>
                                                        toggleItem(
                                                            item.id,
                                                            value === true,
                                                        )
                                                "
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <div class="flex flex-col gap-0.5">
                                                <span
                                                    class="font-label text-label-md text-foreground"
                                                >
                                                    {{ item.name }}
                                                </span>
                                                <span
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{ item.code }} ·
                                                    {{
                                                        item.category?.name ??
                                                        '—'
                                                    }}
                                                </span>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span
                                                class="font-body text-body-sm text-muted-foreground"
                                            >
                                                {{
                                                    item.location_breadcrumb
                                                        .length > 0
                                                        ? item.location_breadcrumb.join(
                                                              ' > ',
                                                          )
                                                        : t(
                                                              'inventory.item.noLocation',
                                                          )
                                                }}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            <span class="tabular-nums">
                                                {{
                                                    formatQuantity(
                                                        numberOf(
                                                            item.total_stock ||
                                                                item.quantity,
                                                        ),
                                                    )
                                                }}
                                                {{ item.unit_label }}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            <ItemStatusBadges :item="item" />
                                        </TableCell>
                                        <TableCell>
                                            <div
                                                class="flex items-center justify-end gap-1"
                                            >
                                                <Button
                                                    as-child
                                                    variant="ghost"
                                                    size="xs"
                                                >
                                                    <Link
                                                        :href="
                                                            inventoryItemUrl(
                                                                household.id,
                                                                item.id,
                                                            )
                                                        "
                                                    >
                                                        {{
                                                            t(
                                                                'inventory.index.table.detail',
                                                            )
                                                        }}
                                                    </Link>
                                                </Button>
                                                <Button
                                                    v-if="can.manage_items"
                                                    type="button"
                                                    variant="ghost"
                                                    size="xs"
                                                    @click="openArchive(item)"
                                                >
                                                    {{
                                                        t(
                                                            'inventory.index.table.archive',
                                                        )
                                                    }}
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>

                        <div
                            v-if="items.data.length > 0"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-card px-4 py-2.5 font-caption text-caption text-muted-foreground"
                        >
                            <div>
                                {{
                                    t('inventory.index.pagination.showing', {
                                        from: items.meta.from ?? 0,
                                        to: items.meta.to ?? 0,
                                        total: items.meta.total,
                                    })
                                }}
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <Select
                                    :model-value="`${items.meta.per_page}`"
                                    @update:model-value="changePerPage"
                                >
                                    <SelectTrigger
                                        size="sm"
                                        class="h-8 w-36 px-2.5 font-caption text-caption"
                                        :aria-label="
                                            t(
                                                'inventory.index.pagination.rowsPerPage',
                                            )
                                        "
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="size in [10, 15, 20, 30, 50]"
                                            :key="size"
                                            :value="`${size}`"
                                        >
                                            {{ size }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <div class="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        :disabled="items.meta.current_page <= 1"
                                        @click="
                                            goToPage(
                                                items.meta.current_page - 1,
                                            )
                                        "
                                    >
                                        {{
                                            t(
                                                'inventory.index.pagination.previous',
                                            )
                                        }}
                                    </Button>
                                    <span class="px-1 tabular-nums">
                                        {{
                                            t(
                                                'inventory.index.pagination.page',
                                                {
                                                    current:
                                                        items.meta.current_page,
                                                    last: items.meta.last_page,
                                                },
                                            )
                                        }}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        :disabled="
                                            items.meta.current_page >=
                                            items.meta.last_page
                                        "
                                        @click="
                                            goToPage(
                                                items.meta.current_page + 1,
                                            )
                                        "
                                    >
                                        {{
                                            t('inventory.index.pagination.next')
                                        }}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <QrScannerModal
        v-model:open="scannerOpen"
        :household-id="household.id"
        :error="scanError"
    />

    <LocationFormModal
        v-model:open="locationFormOpen"
        :household-id="household.id"
        :locations="locations"
        :parent-id="locationFormParentId"
    />

    <LocationMoveModal
        v-model:open="moveLocationOpen"
        :household-id="household.id"
        :location="moveLocationTarget"
        :locations="locations"
    />

    <ArchiveItemModal
        v-model:open="archiveOpen"
        :household-id="household.id"
        :item="archiveTarget"
        :candidates="items.data"
        @archived="onItemArchived"
    />

    <MoveItemModal
        v-model:open="moveItemOpen"
        :household-id="household.id"
        :item="moveItemTarget"
        :locations="locations"
    />

    <BulkMoveItemsModal
        v-model:open="bulkMoveOpen"
        :household-id="household.id"
        :items="selectedItems"
        :locations="locations"
        @moved="onBulkMoved"
    />

    <AlertDialog
        :open="bulkArchiveOpen"
        @update:open="bulkArchiveOpen = $event"
    >
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>
                    {{
                        t('inventory.archive.bulkTitle', {
                            count: selectedItems.length,
                        })
                    }}
                </AlertDialogTitle>
                <AlertDialogDescription>
                    {{ t('inventory.archive.bulkDescription') }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <p
                v-if="bulkArchiveError"
                class="font-body text-body-sm text-destructive"
                role="alert"
            >
                {{ bulkArchiveError }}
            </p>
            <AlertDialogFooter>
                <AlertDialogCancel :disabled="bulkArchiving">
                    {{ t('inventory.archive.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    :disabled="bulkArchiving"
                    @click="confirmBulkArchive"
                >
                    {{
                        bulkArchiving
                            ? t('inventory.archive.archiving')
                            : t('inventory.archive.bulkConfirm')
                    }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
