<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    Check,
    ClipboardList,
    Copy,
    ExternalLink,
    History,
    Image as ImageIcon,
    Info,
    MapPin,
    Pencil,
    Plus,
    Printer,
    RefreshCw,
    TriangleAlert,
    Wrench,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ArchiveItemModal from '@/components/inventory/ArchiveItemModal.vue';
import IncidentModal from '@/components/inventory/IncidentModal.vue';
import IndividualizeUnitsModal from '@/components/inventory/IndividualizeUnitsModal.vue';
import ItemDocumentsPanel from '@/components/inventory/ItemDocumentsPanel.vue';
import ItemLabelModal from '@/components/inventory/ItemLabelModal.vue';
import ItemMaintenanceSection from '@/components/inventory/ItemMaintenanceSection.vue';
import ItemPhotosPanel from '@/components/inventory/ItemPhotosPanel.vue';
import ItemRelationsBlock from '@/components/inventory/ItemRelationsBlock.vue';
import ItemStatusBadges from '@/components/inventory/ItemStatusBadges.vue';
import ItemWarrantySection from '@/components/inventory/ItemWarrantySection.vue';
import MoveItemModal from '@/components/inventory/MoveItemModal.vue';
import MoveUnitsModal from '@/components/inventory/MoveUnitsModal.vue';
import ResolveIncidentModal from '@/components/inventory/ResolveIncidentModal.vue';
import RestockRuleModal from '@/components/inventory/RestockRuleModal.vue';
import StockAdjustModal from '@/components/inventory/StockAdjustModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    formatDate,
    formatDateTime,
    formatMoney,
    formatQuantity,
    inventoryItemUrl,
    inventoryLoansUrl,
    inventoryLocationUrl,
    inventoryUrl,
    numberOf,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryEconomicTransaction,
    InventoryHousehold,
    InventoryIncident,
    InventoryItem,
    InventoryItemDetail,
    InventoryLinkableDocument,
    InventoryLocation,
    InventoryMember,
    InventoryQr,
    InventoryShoppingList,
} from '@/types';

const props = defineProps<{
    household: InventoryHousehold;
    categories: InventoryCategory[];
    locations: InventoryLocation[];
    members: InventoryMember[];
    items: InventoryItem[];
    item: InventoryItemDetail;
    economic_transactions: InventoryEconomicTransaction[];
    shopping_lists: InventoryShoppingList[];
    linkable_documents: InventoryLinkableDocument[];
    can: InventoryCan;
    qr_url: string;
    qr: InventoryQr;
}>();

const { t, locale } = useI18n();

const activeTab = ref('general');
const tabsAnchor = ref<HTMLElement | null>(null);
const copiedPayload = ref(false);
const copiedCode = ref(false);
const copiedBarcode = ref(false);

const moveOpen = ref(false);
const moveUnitsOpen = ref(false);
const individualizeOpen = ref(false);
const stockOpen = ref(false);
const restockOpen = ref(false);
const archiveOpen = ref(false);
const labelOpen = ref(false);
const incidentOpen = ref(false);
const editingIncident = ref<InventoryIncident | null>(null);
const resolveOpen = ref(false);
const resolvingIncident = ref<InventoryIncident | null>(null);

const permissions = computed(() => props.item.permissions);
const isArchived = computed(() => props.item.lifecycle_status === 'archived');
const editUrl = computed(() =>
    inventoryItemUrl(props.household.id, props.item.id, 'edit'),
);
const loansUrl = computed(() => inventoryLoansUrl(props.household.id));
const economyUrl = computed(() => `/households/${props.household.id}/economy`);
const loansWithItemUrl = computed(
    () => `${loansUrl.value}?item=${props.item.id}&new=1`,
);
const canEdit = computed(
    () =>
        props.can.manage_items &&
        permissions.value.can_edit &&
        !isArchived.value,
);
const canMove = computed(
    () =>
        props.can.manage_items &&
        permissions.value.can_move &&
        !isArchived.value,
);
const canManageMaintenance = computed(
    () =>
        props.can.manage_items &&
        permissions.value.can_manage_maintenance &&
        !isArchived.value,
);
const canManageDocuments = computed(
    () =>
        props.can.manage_items &&
        permissions.value.can_manage_documents &&
        !isArchived.value,
);
const canManageLoans = computed(
    () =>
        props.can.manage_loans &&
        permissions.value.can_manage_loans &&
        !isArchived.value,
);
const canArchive = computed(
    () =>
        props.can.manage_items &&
        permissions.value.can_archive &&
        !isArchived.value,
);

const openIncidents = computed(() =>
    props.item.incidents.filter((incident) => incident.is_open),
);
const availableBulk = computed(() => numberOf(props.item.quantity));
const primaryLocationPath = computed(() =>
    props.item.primary_location
        ? props.item.primary_location.breadcrumb_names.join(' > ')
        : t('inventory.show.noLocation'),
);

interface DetailBreadcrumb {
    key: string;
    label: string;
    href?: string;
    mono?: boolean;
}

const categoryFilterUrl = computed(() => {
    const base = inventoryUrl(props.household.id);

    return props.item.category
        ? `${base}?category_id=${encodeURIComponent(props.item.category.id)}`
        : base;
});

const detailBreadcrumbs = computed<DetailBreadcrumb[]>(() => {
    const crumbs: DetailBreadcrumb[] = [
        {
            key: 'inventory',
            label: t('inventory.index.title'),
            href: inventoryUrl(props.household.id),
        },
    ];

    if (props.item.category) {
        crumbs.push({
            key: 'category',
            label: props.item.category.name,
            href: categoryFilterUrl.value,
        });
    }

    const location = props.item.primary_location ?? props.item.location;

    if (location) {
        if (location.breadcrumb.length > 0) {
            for (const entry of location.breadcrumb) {
                crumbs.push({
                    key: `location-${entry.id}`,
                    label: entry.name,
                    href: inventoryLocationUrl(props.household.id, entry.id),
                });
            }
        } else {
            crumbs.push({
                key: `location-${location.id}`,
                label: location.name,
                href: inventoryLocationUrl(props.household.id, location.id),
            });
        }
    } else {
        crumbs.push({
            key: 'no-location',
            label: t('inventory.show.noLocation'),
        });
    }

    crumbs.push({ key: 'code', label: props.item.code, mono: true });

    return crumbs;
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: t('sidebar.inventory'),
                href: inventoryUrl(props.household.id),
            },
            {
                title: props.item.name,
                href: inventoryItemUrl(props.household.id, props.item.id),
            },
        ],
    });
});
const editTransactionLink = (transactionId: string): string =>
    `/households/${props.household.id}/economy/${transactionId}`;

const warrantySummaryLabel = computed(() => {
    const summary = props.item.warranty_summary;

    if (summary.status === 'none') {
        return t('inventory.show.noWarranty');
    }

    if (summary.expires_at) {
        return formatDate(summary.expires_at, locale.value);
    }

    return t('inventory.show.warrantyActive');
});

const warrantySummaryHint = computed(() => {
    const summary = props.item.warranty_summary;

    if (summary.status === 'none') {
        return t('inventory.show.warrantyNoneHint');
    }

    return t(`inventory.warrantyStatuses.${summary.status}`);
});

const nextMaintenanceLabel = computed(() =>
    props.item.next_maintenance_at
        ? formatDate(props.item.next_maintenance_at, locale.value)
        : t('inventory.show.noMaintenance'),
);

const totalCostLabel = computed(() =>
    formatMoney(props.item.total_cost_minor, props.item.currency, locale.value),
);

const technicalRows = computed(() => {
    const rows: Array<{
        label: string;
        value: string;
        isLink?: boolean;
    }> = [];

    if (props.item.manufacturer) {
        rows.push({
            label: t('inventory.form.manufacturer'),
            value: props.item.manufacturer,
        });
    }

    if (props.item.model) {
        rows.push({
            label: t('inventory.form.model'),
            value: props.item.model,
        });
    }

    if (props.item.serial_number) {
        rows.push({
            label: t('inventory.form.serialNumber'),
            value: props.item.serial_number,
        });
    }

    if (props.item.manufacturer_ref) {
        rows.push({
            label: t('inventory.form.manufacturerRef'),
            value: props.item.manufacturer_ref,
        });
    }

    if (props.item.manufactured_at) {
        rows.push({
            label: t('inventory.form.manufacturedAt'),
            value: formatDate(props.item.manufactured_at, locale.value),
        });
    }

    if (props.item.manufacturer_url) {
        rows.push({
            label: t('inventory.form.manufacturerUrl'),
            value: props.item.manufacturer_url,
            isLink: true,
        });
    }

    for (const spec of props.item.specs) {
        rows.push({
            label: spec.label,
            value: spec.value ?? '—',
        });
    }

    return rows;
});

const acquisitionLink = computed(
    () =>
        props.item.economic_links.find((link) => link.role === 'acquisition') ??
        null,
);

const installationLink = computed(
    () =>
        props.item.economic_links.find(
            (link) => link.role === 'installation',
        ) ?? null,
);

function locationLabel(locationId: string): string {
    const location = props.locations.find((entry) => entry.id === locationId);

    return location ? location.breadcrumb_names.join(' > ') : locationId;
}

function goToTab(tab: string): void {
    activeTab.value = tab;

    if (tabsAnchor.value) {
        tabsAnchor.value.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function openCreateIncident(): void {
    editingIncident.value = null;
    incidentOpen.value = true;
}

function openEditIncident(incident: InventoryIncident): void {
    editingIncident.value = incident;
    incidentOpen.value = true;
}

function openResolveIncident(incident: InventoryIncident): void {
    resolvingIncident.value = incident;
    resolveOpen.value = true;
}

async function copyText(
    value: string,
    target: 'payload' | 'code' | 'barcode',
): Promise<void> {
    const set = (flag: boolean): void => {
        if (target === 'payload') {
            copiedPayload.value = flag;
        } else if (target === 'code') {
            copiedCode.value = flag;
        } else {
            copiedBarcode.value = flag;
        }
    };

    try {
        await navigator.clipboard.writeText(value);
        set(true);
        window.setTimeout(() => {
            set(false);
        }, 1800);
    } catch {
        set(false);
    }
}

function roleLabel(role: string): string {
    return t(`inventory.show.economyRoles.${role}`);
}
</script>

<template>
    <Head :title="item.name" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-5 sm:px-8"
        >
            <div class="flex flex-col gap-2">
                <nav
                    class="flex flex-wrap items-center gap-1 font-caption text-caption text-muted-foreground"
                >
                    <template
                        v-for="(crumb, index) in detailBreadcrumbs"
                        :key="crumb.key"
                    >
                        <Link
                            v-if="crumb.href"
                            :href="crumb.href"
                            class="max-w-[220px] truncate hover:text-foreground"
                        >
                            {{ crumb.label }}
                        </Link>
                        <span
                            v-else
                            :class="crumb.mono ? 'font-mono' : 'truncate'"
                        >
                            {{ crumb.label }}
                        </span>
                        <span
                            v-if="index < detailBreadcrumbs.length - 1"
                            aria-hidden="true"
                        >
                            /
                        </span>
                    </template>
                </nav>

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 flex-col gap-2">
                        <h1
                            class="font-headline text-headline-lg text-foreground"
                        >
                            {{ item.name }}
                        </h1>
                        <ItemStatusBadges :item="item" />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-if="canMove"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="moveOpen = true"
                        >
                            <MapPin aria-hidden="true" />
                            {{ t('inventory.show.actions.move') }}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="goToTab('technical')"
                        >
                            <Info aria-hidden="true" />
                            {{ t('inventory.show.actions.addInfo') }}
                        </Button>
                        <Button
                            v-if="canManageLoans && item.available_quantity > 0"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="loansWithItemUrl">
                                <ClipboardList aria-hidden="true" />
                                {{ t('inventory.show.actions.loan') }}
                            </Link>
                        </Button>
                        <Button
                            v-if="canEdit"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="editUrl">
                                <Pencil aria-hidden="true" />
                                {{ t('inventory.show.actions.edit') }}
                            </Link>
                        </Button>
                    </div>
                </div>

                <div
                    v-if="isArchived"
                    class="rounded-md border border-warning/40 bg-warning/10 px-3 py-2.5 font-body text-body-sm text-foreground"
                >
                    {{
                        t('inventory.show.archivedBanner', {
                            date: formatDate(item.archived_at, locale),
                        })
                    }}
                </div>

                <div
                    v-if="!isArchived"
                    class="flex flex-wrap items-center gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.show.lifecycle.label') }}
                    </span>
                    <Button
                        v-if="canEdit"
                        type="button"
                        variant="ghost"
                        size="xs"
                        @click="individualizeOpen = true"
                    >
                        {{ t('inventory.show.lifecycle.individualize') }}
                    </Button>
                    <Button
                        v-if="canEdit"
                        type="button"
                        variant="ghost"
                        size="xs"
                        @click="openCreateIncident"
                    >
                        {{ t('inventory.show.lifecycle.incident') }}
                    </Button>
                    <Button
                        v-if="canEdit"
                        type="button"
                        variant="ghost"
                        size="xs"
                        @click="restockOpen = true"
                    >
                        {{ t('inventory.show.lifecycle.restock') }}
                    </Button>
                    <Button
                        v-if="canArchive"
                        type="button"
                        variant="ghost"
                        size="xs"
                        class="text-destructive"
                        @click="archiveOpen = true"
                    >
                        {{ t('inventory.show.lifecycle.archive') }}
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
                        {{ t('inventory.show.summary.warranty') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ warrantySummaryLabel }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ warrantySummaryHint }}
                    </span>
                </div>
                <div
                    class="flex flex-col gap-1 rounded-lg border border-border bg-card p-3"
                >
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('inventory.show.summary.nextMaintenance') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ nextMaintenanceLabel }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('inventory.show.summary.tasksCount', {
                                count: item.maintenance_tasks.length,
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
                        {{ t('inventory.show.summary.totalCost') }}
                    </span>
                    <span class="font-label text-label-md text-foreground">
                        {{ totalCostLabel }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('inventory.show.summary.loansCount', {
                                count: item.active_loans_count,
                            })
                        }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <div
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-label text-label-md text-foreground">
                            {{ t('inventory.show.qr.title') }}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            @click="labelOpen = true"
                        >
                            <Printer aria-hidden="true" />
                            {{ t('inventory.show.qr.print') }}
                        </Button>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <img
                            :src="qr_url"
                            :alt="qr.code"
                            class="size-24 rounded-md border border-border bg-white p-1.5"
                        />
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-mono text-body-sm text-foreground"
                                >
                                    {{ item.code }}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    @click="copyText(item.code, 'code')"
                                >
                                    <Check
                                        v-if="copiedCode"
                                        aria-hidden="true"
                                    />
                                    <Copy v-else aria-hidden="true" />
                                    {{
                                        copiedCode
                                            ? t('inventory.show.qr.copied')
                                            : t('inventory.show.qr.copy')
                                    }}
                                </Button>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="min-w-0 truncate font-mono text-caption text-muted-foreground"
                                >
                                    {{ qr.payload }}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    @click="copyText(qr.payload, 'payload')"
                                >
                                    <Check
                                        v-if="copiedPayload"
                                        aria-hidden="true"
                                    />
                                    <Copy v-else aria-hidden="true" />
                                    {{
                                        copiedPayload
                                            ? t('inventory.show.qr.copied')
                                            : t('inventory.show.qr.copy')
                                    }}
                                </Button>
                            </div>
                            <div
                                v-if="item.barcode"
                                class="flex items-center gap-2"
                            >
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.show.qr.ean') }}:
                                </span>
                                <span
                                    class="font-mono text-caption text-foreground"
                                >
                                    {{ item.barcode }}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    @click="copyText(item.barcode, 'barcode')"
                                >
                                    <Check
                                        v-if="copiedBarcode"
                                        aria-hidden="true"
                                    />
                                    <Copy v-else aria-hidden="true" />
                                    {{
                                        copiedBarcode
                                            ? t('inventory.show.qr.copied')
                                            : t('inventory.show.qr.copy')
                                    }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-label text-label-md text-foreground">
                            {{
                                t('inventory.show.photosCount', {
                                    count: item.photos.length,
                                })
                            }}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            @click="goToTab('general')"
                        >
                            <ImageIcon aria-hidden="true" />
                            {{ t('inventory.show.managePhotos') }}
                        </Button>
                    </div>
                    <div class="flex items-center gap-3">
                        <img
                            v-if="item.primary_photo?.url"
                            :src="item.primary_photo.url"
                            :alt="item.name"
                            class="size-24 rounded-md border border-border object-cover"
                        />
                        <div
                            v-else
                            class="flex size-24 items-center justify-center rounded-md border border-dashed border-border text-muted-foreground"
                        >
                            <ImageIcon class="size-6" aria-hidden="true" />
                        </div>
                        <div
                            class="flex min-w-0 flex-col gap-1 font-caption text-caption text-muted-foreground"
                        >
                            <span>
                                {{ t('inventory.show.categoryLabel') }}:
                                {{ item.category?.name ?? '—' }}
                            </span>
                            <span>
                                {{ t('inventory.show.locationLabel') }}:
                                {{ primaryLocationPath }}
                            </span>
                            <span>
                                {{ t('inventory.show.quantityLabel') }}:
                                {{ formatQuantity(numberOf(item.total_stock)) }}
                                {{ item.unit_label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div ref="tabsAnchor" class="px-4 py-5 sm:px-8">
            <Tabs
                :model-value="activeTab"
                class="w-full"
                @update:model-value="(value) => (activeTab = String(value))"
            >
                <TabsList
                    class="flex h-auto w-full flex-wrap justify-start gap-1 p-1"
                >
                    <TabsTrigger value="general">
                        {{ t('inventory.show.tabs.general') }}
                    </TabsTrigger>
                    <TabsTrigger value="locations">
                        {{ t('inventory.show.tabs.locations') }}
                    </TabsTrigger>
                    <TabsTrigger value="technical">
                        {{ t('inventory.show.tabs.technical') }}
                    </TabsTrigger>
                    <TabsTrigger value="maintenance">
                        {{ t('inventory.show.tabs.maintenance') }}
                    </TabsTrigger>
                    <TabsTrigger value="economy">
                        {{ t('inventory.show.tabs.economy') }}
                    </TabsTrigger>
                    <TabsTrigger value="warranties">
                        {{ t('inventory.show.tabs.warranties') }}
                    </TabsTrigger>
                    <TabsTrigger value="documents">
                        {{
                            t('inventory.show.tabs.documents', {
                                count: item.documents.length,
                            })
                        }}
                    </TabsTrigger>
                    <TabsTrigger value="components">
                        {{ t('inventory.show.tabs.components') }}
                    </TabsTrigger>
                    <TabsTrigger value="consumables">
                        {{ t('inventory.show.tabs.consumables') }}
                    </TabsTrigger>
                    <TabsTrigger value="history">
                        {{ t('inventory.show.tabs.history') }}
                    </TabsTrigger>
                </TabsList>

                <!-- General -->
                <TabsContent value="general" class="mt-4 flex flex-col gap-4">
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.general.description') }}
                            </h2>
                            <p
                                v-if="item.description"
                                class="font-body text-body-sm text-foreground"
                            >
                                {{ item.description }}
                            </p>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.show.general.noDescription') }}
                            </p>
                            <Separator />
                            <dl class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.show.general.category')
                                        }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ item.category?.name ?? '—' }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.show.general.condition',
                                            )
                                        }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ item.condition_label }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.show.general.owner') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            item.owner_type === 'member'
                                                ? (item.owner_member?.name ??
                                                  t(
                                                      'inventory.form.ownerMember',
                                                  ))
                                                : t(
                                                      'inventory.form.ownerHousehold',
                                                  )
                                        }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.show.general.location')
                                        }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ primaryLocationPath }}
                                    </dd>
                                </div>
                            </dl>
                            <div
                                v-if="item.tags.length > 0"
                                class="flex flex-wrap gap-1.5"
                            >
                                <Badge
                                    v-for="tag in item.tags"
                                    :key="tag"
                                    variant="secondary"
                                >
                                    #{{ tag }}
                                </Badge>
                            </div>
                        </section>

                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.stock.title') }}
                                </h2>
                                <Button
                                    v-if="canEdit"
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    data-test="item-adjust-stock"
                                    @click="stockOpen = true"
                                >
                                    <RefreshCw aria-hidden="true" />
                                    {{ t('inventory.show.stock.adjust') }}
                                </Button>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.show.stock.total') }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            formatQuantity(
                                                numberOf(item.total_stock),
                                            )
                                        }}
                                        {{ item.unit_label }}
                                    </span>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.show.stock.bulk') }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ formatQuantity(availableBulk) }}
                                    </span>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.show.stock.units') }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ item.units_count }}
                                    </span>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.show.stock.loaned') }}
                                    </span>
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            formatQuantity(
                                                item.active_loaned_quantity,
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>
                            <p
                                v-if="item.stock_low"
                                class="flex items-center gap-2 rounded-md border border-warning/40 bg-warning/10 px-3 py-2 font-body text-body-sm text-foreground"
                            >
                                <TriangleAlert
                                    class="size-4 shrink-0 text-warning"
                                    aria-hidden="true"
                                />
                                {{ t('inventory.show.stock.lowStockHint') }}
                            </p>
                            <div
                                v-if="item.restock_rule"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            t('inventory.restockSummary.active')
                                        }}
                                    </p>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.restockSummary.summary',
                                                {
                                                    min: numberOf(
                                                        item.restock_rule
                                                            .min_quantity,
                                                    ),
                                                    target:
                                                        item.restock_rule
                                                            .target_quantity !==
                                                        null
                                                            ? numberOf(
                                                                  item
                                                                      .restock_rule
                                                                      .target_quantity,
                                                              )
                                                            : '—',
                                                    threshold:
                                                        item.restock_rule
                                                            .warning_threshold !==
                                                        null
                                                            ? numberOf(
                                                                  item
                                                                      .restock_rule
                                                                      .warning_threshold,
                                                              )
                                                            : '—',
                                                },
                                            )
                                        }}
                                        <template
                                            v-if="
                                                item.restock_rule
                                                    .default_shopping_list
                                            "
                                        >
                                            ·
                                            {{
                                                item.restock_rule
                                                    .default_shopping_list.name
                                            }}
                                        </template>
                                    </p>
                                </div>
                                <Button
                                    v-if="canEdit"
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    @click="restockOpen = true"
                                >
                                    {{ t('inventory.restockSummary.edit') }}
                                </Button>
                            </div>
                            <p
                                v-else-if="canEdit"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.restockSummary.inactive') }}
                                <button
                                    type="button"
                                    class="font-label text-primary hover:underline"
                                    @click="restockOpen = true"
                                >
                                    {{
                                        t('inventory.restockSummary.configure')
                                    }}
                                </button>
                            </p>
                        </section>
                    </div>

                    <section
                        v-if="openIncidents.length > 0"
                        class="flex flex-col gap-2 rounded-lg border border-destructive/40 bg-destructive/5 p-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.openIncidents.title') }}
                            </h2>
                            <Button
                                v-if="canManageMaintenance"
                                type="button"
                                variant="outline"
                                size="xs"
                                @click="openCreateIncident"
                            >
                                <Plus aria-hidden="true" />
                                {{ t('inventory.show.incidents.register') }}
                            </Button>
                        </div>
                        <ul class="grid gap-2">
                            <li
                                v-for="incident in openIncidents"
                                :key="incident.id"
                                class="flex flex-col gap-2 rounded-md border border-border bg-card p-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <p
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{ incident.title }}
                                        </p>
                                        <Badge variant="destructive">
                                            {{ incident.impact_label }}
                                        </Badge>
                                    </div>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            formatDate(
                                                incident.occurred_at,
                                                locale,
                                            )
                                        }}
                                        · {{ incident.status_label }}
                                    </p>
                                    <p
                                        v-if="incident.description"
                                        class="mt-1 font-body text-body-sm text-muted-foreground"
                                    >
                                        {{ incident.description }}
                                    </p>
                                </div>
                                <Button
                                    v-if="canManageMaintenance"
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    @click="openResolveIncident(incident)"
                                >
                                    {{ t('inventory.show.incidents.resolve') }}
                                </Button>
                            </li>
                        </ul>
                    </section>

                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.photosTitle') }}
                            </h2>
                        </div>
                        <ItemPhotosPanel
                            :household-id="household.id"
                            :item-id="item.id"
                            :photos="item.photos"
                            :can-manage="canManageDocuments"
                        />
                    </section>
                </TabsContent>

                <!-- Ubicaciones -->
                <TabsContent value="locations" class="mt-4 flex flex-col gap-4">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.locations.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.show.locations.description',
                                        )
                                    }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button
                                    v-if="canEdit"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="individualizeOpen = true"
                                >
                                    {{
                                        t(
                                            'inventory.show.locations.individualize',
                                        )
                                    }}
                                </Button>
                                <Button
                                    v-if="canMove"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="moveOpen = true"
                                >
                                    {{ t('inventory.show.locations.move') }}
                                </Button>
                                <Button
                                    v-if="canMove && item.units.length > 0"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="moveUnitsOpen = true"
                                >
                                    {{
                                        t('inventory.show.locations.moveUnits')
                                    }}
                                </Button>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1">
                            <p class="font-label text-label-md text-foreground">
                                {{ t('inventory.show.locations.lots') }}
                            </p>
                            <p
                                v-if="item.lots.length === 0"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.show.locations.noLots') }}
                            </p>
                            <ul v-else class="grid gap-2">
                                <li
                                    v-for="lot in item.lots"
                                    :key="lot.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                                >
                                    <span
                                        class="flex items-center gap-2 font-label text-label-md text-foreground"
                                    >
                                        <MapPin
                                            class="size-4 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        {{ locationLabel(lot.location_id) }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ formatQuantity(lot.quantity) }}
                                        {{ item.unit_label }}
                                        <template v-if="lot.notes">
                                            · {{ lot.notes }}
                                        </template>
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <Separator />

                        <div class="flex flex-col gap-1">
                            <p class="font-label text-label-md text-foreground">
                                {{
                                    t('inventory.show.locations.unitsTitle', {
                                        count: item.units.length,
                                    })
                                }}
                            </p>
                            <p
                                v-if="item.units.length === 0"
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.show.locations.noUnits') }}
                            </p>
                            <ul v-else class="grid gap-2">
                                <li
                                    v-for="unit in item.units"
                                    :key="unit.id"
                                    class="flex flex-wrap items-center gap-3 rounded-md border border-border px-3 py-2"
                                >
                                    <img
                                        v-if="unit.qr_url"
                                        :src="unit.qr_url"
                                        :alt="unit.qr_code"
                                        class="size-10 rounded border border-border bg-white p-0.5"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{
                                                unit.serial_number ??
                                                unit.qr_code
                                            }}
                                        </p>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ unit.qr_code }}
                                            <template v-if="unit.location">
                                                · {{ unit.location.name }}
                                            </template>
                                            <template
                                                v-if="unit.condition_label"
                                            >
                                                · {{ unit.condition_label }}
                                            </template>
                                        </p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </section>
                </TabsContent>

                <!-- Info técnica -->
                <TabsContent value="technical" class="mt-4 flex flex-col gap-4">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.technical.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.show.technical.description',
                                        )
                                    }}
                                </p>
                            </div>
                            <Button
                                v-if="canEdit"
                                variant="outline"
                                size="sm"
                                as-child
                            >
                                <Link :href="editUrl">
                                    <Pencil aria-hidden="true" />
                                    {{ t('inventory.show.technical.edit') }}
                                </Link>
                            </Button>
                        </div>

                        <p
                            v-if="technicalRows.length === 0"
                            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.show.technical.empty') }}
                        </p>
                        <dl
                            v-else
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                        >
                            <div
                                v-for="row in technicalRows"
                                :key="row.label"
                                class="flex flex-col gap-0.5 rounded-md border border-border px-3 py-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ row.label }}
                                </dt>
                                <dd
                                    class="font-label text-label-md break-words text-foreground"
                                >
                                    <a
                                        v-if="row.isLink"
                                        :href="row.value"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex items-center gap-1 text-primary hover:underline"
                                    >
                                        {{ row.value }}
                                        <ExternalLink
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                    </a>
                                    <template v-else>
                                        {{ row.value }}
                                    </template>
                                </dd>
                            </div>
                        </dl>
                    </section>
                </TabsContent>

                <!-- Mantenimiento -->
                <TabsContent
                    value="maintenance"
                    class="mt-4 flex flex-col gap-4"
                >
                    <section
                        class="rounded-lg border border-border bg-card p-4"
                    >
                        <ItemMaintenanceSection
                            :household-id="household.id"
                            :item-id="item.id"
                            :tasks="item.maintenance_tasks"
                            :logs="item.maintenance_logs"
                            :members="members"
                            :transactions="economic_transactions"
                            :currency="item.currency ?? 'EUR'"
                            :can-manage="canManageMaintenance"
                            :can-complete="canManageMaintenance"
                        />
                    </section>

                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.incidents.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.show.incidents.description',
                                        )
                                    }}
                                </p>
                            </div>
                            <Button
                                v-if="canManageMaintenance"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="openCreateIncident"
                            >
                                <Plus aria-hidden="true" />
                                {{ t('inventory.show.incidents.register') }}
                            </Button>
                        </div>

                        <p
                            v-if="item.incidents.length === 0"
                            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.show.incidents.empty') }}
                        </p>
                        <ul v-else class="grid gap-2">
                            <li
                                v-for="incident in item.incidents"
                                :key="incident.id"
                                class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <p
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{ incident.title }}
                                        </p>
                                        <Badge
                                            :variant="
                                                incident.is_open
                                                    ? 'destructive'
                                                    : 'secondary'
                                            "
                                        >
                                            {{ incident.status_label }}
                                        </Badge>
                                        <Badge variant="outline">
                                            {{ incident.impact_label }}
                                        </Badge>
                                    </div>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            formatDate(
                                                incident.occurred_at,
                                                locale,
                                            )
                                        }}
                                        <template v-if="incident.cost_minor">
                                            ·
                                            {{
                                                formatMoney(
                                                    incident.cost_minor,
                                                    incident.currency,
                                                    locale,
                                                )
                                            }}
                                        </template>
                                    </p>
                                    <p
                                        v-if="incident.description"
                                        class="mt-1 font-body text-body-sm text-muted-foreground"
                                    >
                                        {{ incident.description }}
                                    </p>
                                    <p
                                        v-if="incident.resolution_notes"
                                        class="mt-1 font-body text-body-sm text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.show.incidents.resolution',
                                            )
                                        }}:
                                        {{ incident.resolution_notes }}
                                    </p>
                                </div>
                                <div
                                    v-if="canManageMaintenance"
                                    class="flex shrink-0 items-center gap-1"
                                >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('inventory.show.incidents.edit')
                                        "
                                        @click="openEditIncident(incident)"
                                    >
                                        <Pencil aria-hidden="true" />
                                    </Button>
                                    <Button
                                        v-if="incident.is_open"
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        @click="openResolveIncident(incident)"
                                    >
                                        {{
                                            t(
                                                'inventory.show.incidents.resolve',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </li>
                        </ul>
                    </section>
                </TabsContent>

                <!-- Economía -->
                <TabsContent value="economy" class="mt-4 flex flex-col gap-4">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.economy.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('inventory.show.economy.description')
                                    }}
                                </p>
                            </div>
                            <Button variant="outline" size="sm" as-child>
                                <Link :href="economyUrl">
                                    <ExternalLink aria-hidden="true" />
                                    {{
                                        t('inventory.show.economy.openEconomy')
                                    }}
                                </Link>
                            </Button>
                        </div>

                        <dl
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div
                                class="flex flex-col gap-0.5 rounded-md border border-border px-3 py-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.show.economy.purchase') }}
                                </dt>
                                <dd
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        formatMoney(
                                            item.cost_totals.purchase_minor,
                                            item.cost_totals.currency,
                                            locale,
                                        )
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex flex-col gap-0.5 rounded-md border border-border px-3 py-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('inventory.show.economy.installation')
                                    }}
                                </dt>
                                <dd
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        formatMoney(
                                            item.cost_totals.installation_minor,
                                            item.cost_totals.currency,
                                            locale,
                                        )
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex flex-col gap-0.5 rounded-md border border-border px-3 py-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('inventory.show.economy.maintenance')
                                    }}
                                </dt>
                                <dd
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        formatMoney(
                                            item.cost_totals.maintenance_minor,
                                            item.cost_totals.currency,
                                            locale,
                                        )
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex flex-col gap-0.5 rounded-md border border-border px-3 py-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.show.economy.total') }}
                                </dt>
                                <dd
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        formatMoney(
                                            item.cost_totals.total_minor,
                                            item.cost_totals.currency,
                                            locale,
                                        )
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-2 rounded-lg border border-border bg-card p-4"
                        >
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.economy.acquisition') }}
                            </h3>
                            <dl class="grid grid-cols-2 gap-2">
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.acquiredAt') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            formatDate(
                                                item.acquired_at,
                                                locale,
                                            ) || '—'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.purchasePrice') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            item.purchase_price_minor !== null
                                                ? formatMoney(
                                                      item.purchase_price_minor,
                                                      item.currency,
                                                      locale,
                                                  )
                                                : '—'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.supplier') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ item.supplier ?? '—' }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.form.acquisitionMethod',
                                            )
                                        }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            item.acquisition_method
                                                ? t(
                                                      `inventory.acquisitionMethods.${item.acquisition_method}`,
                                                  )
                                                : '—'
                                        }}
                                    </dd>
                                </div>
                            </dl>
                            <Link
                                v-if="acquisitionLink"
                                :href="
                                    editTransactionLink(
                                        acquisitionLink.transaction_id,
                                    )
                                "
                                class="inline-flex items-center gap-1 font-caption text-caption text-primary hover:underline"
                            >
                                {{ t('inventory.show.economy.openExpense') }}
                                <ExternalLink
                                    class="size-3"
                                    aria-hidden="true"
                                />
                            </Link>
                        </section>

                        <section
                            class="flex flex-col gap-2 rounded-lg border border-border bg-card p-4"
                        >
                            <h3
                                class="font-title text-title-md text-foreground"
                            >
                                {{
                                    t(
                                        'inventory.show.economy.installationTitle',
                                    )
                                }}
                            </h3>
                            <dl class="grid grid-cols-2 gap-2">
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.installedAt') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            formatDate(
                                                item.installed_at,
                                                locale,
                                            ) || '—'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.commissionedAt') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            formatDate(
                                                item.commissioned_at,
                                                locale,
                                            ) || '—'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.form.installerName') }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ item.installer_name ?? '—' }}
                                    </dd>
                                </div>
                                <div class="flex flex-col">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.form.installationCost')
                                        }}
                                    </dt>
                                    <dd
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{
                                            item.installation_cost_minor !==
                                            null
                                                ? formatMoney(
                                                      item.installation_cost_minor,
                                                      item.currency,
                                                      locale,
                                                  )
                                                : '—'
                                        }}
                                    </dd>
                                </div>
                            </dl>
                            <Link
                                v-if="installationLink"
                                :href="
                                    editTransactionLink(
                                        installationLink.transaction_id,
                                    )
                                "
                                class="inline-flex items-center gap-1 font-caption text-caption text-primary hover:underline"
                            >
                                {{ t('inventory.show.economy.openExpense') }}
                                <ExternalLink
                                    class="size-3"
                                    aria-hidden="true"
                                />
                            </Link>
                        </section>
                    </div>

                    <section
                        class="flex flex-col gap-2 rounded-lg border border-border bg-card p-4"
                    >
                        <h3 class="font-title text-title-md text-foreground">
                            {{ t('inventory.show.economy.linkedTitle') }}
                        </h3>
                        <p
                            v-if="item.economic_links.length === 0"
                            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.show.economy.linkedEmpty') }}
                        </p>
                        <ul v-else class="grid gap-2">
                            <li
                                v-for="link in item.economic_links"
                                :key="`${link.role}-${link.transaction_id}`"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="truncate font-label text-label-md text-foreground"
                                    >
                                        {{ link.title ?? roleLabel(link.role) }}
                                    </p>
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ roleLabel(link.role) }}
                                        <template
                                            v-if="link.amount_minor !== null"
                                        >
                                            ·
                                            {{
                                                formatMoney(
                                                    link.amount_minor,
                                                    link.currency,
                                                    locale,
                                                )
                                            }}
                                        </template>
                                        <template v-if="link.occurred_at">
                                            ·
                                            {{
                                                formatDate(
                                                    link.occurred_at,
                                                    locale,
                                                )
                                            }}
                                        </template>
                                    </p>
                                </div>
                                <Link
                                    :href="
                                        editTransactionLink(link.transaction_id)
                                    "
                                    class="inline-flex items-center gap-1 font-caption text-caption text-primary hover:underline"
                                >
                                    {{
                                        t('inventory.show.economy.openExpense')
                                    }}
                                    <ExternalLink
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </li>
                        </ul>
                    </section>
                </TabsContent>

                <!-- Garantías -->
                <TabsContent
                    value="warranties"
                    class="mt-4 flex flex-col gap-4"
                >
                    <section
                        class="rounded-lg border border-border bg-card p-4"
                    >
                        <ItemWarrantySection
                            :household-id="household.id"
                            :item-id="item.id"
                            :warranties="item.warranties"
                            :documents="item.documents"
                            :can-manage="canManageDocuments"
                        />
                    </section>
                </TabsContent>

                <!-- Documentación -->
                <TabsContent value="documents" class="mt-4 flex flex-col gap-4">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div>
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.documents.title') }}
                            </h2>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.show.documents.description') }}
                            </p>
                        </div>
                        <ItemDocumentsPanel
                            :household-id="household.id"
                            :item-id="item.id"
                            :documents="item.documents"
                            :linkable-documents="linkable_documents"
                            :can-manage="canManageDocuments"
                        />
                    </section>
                </TabsContent>

                <!-- Componentes -->
                <TabsContent
                    value="components"
                    class="mt-4 flex flex-col gap-4"
                >
                    <section
                        class="rounded-lg border border-border bg-card p-4"
                    >
                        <ItemRelationsBlock
                            :household-id="household.id"
                            :item-id="item.id"
                            :relations="item.relations"
                            :items="items"
                            :categories="categories"
                            :locations="locations"
                            mode="component"
                            :can-manage="canEdit"
                        />
                    </section>
                </TabsContent>

                <!-- Consumibles -->
                <TabsContent
                    value="consumables"
                    class="mt-4 flex flex-col gap-4"
                >
                    <section
                        class="rounded-lg border border-border bg-card p-4"
                    >
                        <ItemRelationsBlock
                            :household-id="household.id"
                            :item-id="item.id"
                            :relations="item.relations"
                            :items="items"
                            :categories="categories"
                            :locations="locations"
                            mode="consumable"
                            :can-manage="canEdit"
                        />
                    </section>
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{ t('inventory.show.restock.title') }}
                                </h2>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('inventory.show.restock.description')
                                    }}
                                </p>
                            </div>
                            <Button
                                v-if="canEdit"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="restockOpen = true"
                            >
                                <Wrench aria-hidden="true" />
                                {{
                                    item.restock_rule
                                        ? t('inventory.restockSummary.edit')
                                        : t(
                                              'inventory.restockSummary.configure',
                                          )
                                }}
                            </Button>
                        </div>
                        <p
                            v-if="item.restock_rule"
                            class="rounded-md border border-border bg-secondary/30 px-3 py-2.5 font-body text-body-sm text-foreground"
                        >
                            {{
                                t('inventory.restockSummary.summary', {
                                    min: numberOf(
                                        item.restock_rule.min_quantity,
                                    ),
                                    target:
                                        item.restock_rule.target_quantity !==
                                        null
                                            ? numberOf(
                                                  item.restock_rule
                                                      .target_quantity,
                                              )
                                            : '—',
                                    threshold:
                                        item.restock_rule.warning_threshold !==
                                        null
                                            ? numberOf(
                                                  item.restock_rule
                                                      .warning_threshold,
                                              )
                                            : '—',
                                })
                            }}
                            <template
                                v-if="item.restock_rule.default_shopping_list"
                            >
                                ·
                                {{
                                    item.restock_rule.default_shopping_list.name
                                }}
                            </template>
                        </p>
                        <p
                            v-else
                            class="rounded-md border border-border px-3 py-2.5 font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.restockSummary.inactive') }}
                        </p>
                    </section>
                </TabsContent>

                <!-- Historial -->
                <TabsContent value="history" class="mt-4 flex flex-col gap-4">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div class="flex items-center gap-2">
                            <History
                                class="size-5 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.show.history.title') }}
                            </h2>
                        </div>
                        <p
                            v-if="item.activity.length === 0"
                            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.show.history.empty') }}
                        </p>
                        <ol v-else class="grid gap-2">
                            <li
                                v-for="entry in item.activity"
                                :key="entry.id"
                                class="flex flex-col gap-1 rounded-md border border-border px-3 py-2.5"
                            >
                                <p
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ entry.description ?? entry.type }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    <template v-if="entry.actor">
                                        {{
                                            t('inventory.show.history.by', {
                                                name: entry.actor.name,
                                            })
                                        }}
                                        ·
                                    </template>
                                    {{
                                        formatDateTime(entry.created_at, locale)
                                    }}
                                </p>
                            </li>
                        </ol>
                    </section>
                </TabsContent>
            </Tabs>
        </div>

        <MoveItemModal
            v-model:open="moveOpen"
            :household-id="household.id"
            :item="item"
            :locations="locations"
            :available-quantity="availableBulk"
        />

        <MoveUnitsModal
            v-model:open="moveUnitsOpen"
            :household-id="household.id"
            :item-id="item.id"
            :units="item.units"
            :locations="locations"
        />

        <IndividualizeUnitsModal
            v-model:open="individualizeOpen"
            :household-id="household.id"
            :item-id="item.id"
            :locations="locations"
            :available-bulk="availableBulk"
            :current-units="item.units_count"
            :default-location-id="
                item.primary_location?.id ?? item.lots[0]?.location_id ?? null
            "
        />

        <StockAdjustModal
            v-model:open="stockOpen"
            :household-id="household.id"
            :item-id="item.id"
            :current-stock="item.total_stock"
            :unit-label="item.unit_label"
        />

        <RestockRuleModal
            v-model:open="restockOpen"
            :household-id="household.id"
            :item-id="item.id"
            :rule="item.restock_rule"
            :shopping-lists="shopping_lists"
            :current-stock="item.total_stock"
            :unit-label="item.unit_label"
        />

        <ArchiveItemModal
            v-model:open="archiveOpen"
            :household-id="household.id"
            :item="item"
            :candidates="items"
        />

        <ItemLabelModal v-model:open="labelOpen" :item="item" :qr="qr" />

        <IncidentModal
            v-model:open="incidentOpen"
            :household-id="household.id"
            :item-id="item.id"
            :incident="editingIncident"
            :transactions="economic_transactions"
            :currency="item.currency ?? 'EUR'"
        />

        <ResolveIncidentModal
            v-model:open="resolveOpen"
            :household-id="household.id"
            :item-id="item.id"
            :incident="resolvingIncident"
            :transactions="economic_transactions"
            :currency="item.currency ?? 'EUR'"
        />
    </div>
</template>
