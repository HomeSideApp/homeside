<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    Check,
    Copy,
    Image,
    MoveRight,
    Pencil,
    Plus,
    Printer,
    QrCode,
    Tag,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ArchiveItemModal from '@/components/inventory/ArchiveItemModal.vue';
import ItemStatusBadges from '@/components/inventory/ItemStatusBadges.vue';
import LocationAssignModal from '@/components/inventory/LocationAssignModal.vue';
import LocationFormModal from '@/components/inventory/LocationFormModal.vue';
import LocationLabelModal from '@/components/inventory/LocationLabelModal.vue';
import LocationMoveModal from '@/components/inventory/LocationMoveModal.vue';
import MoveItemModal from '@/components/inventory/MoveItemModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    formatDate,
    formatDateTime,
    formatQuantity,
    inventoryIcon,
    inventoryItemUrl,
    inventoryLocationUrl,
    inventoryUrl,
    locationIcon,
    numberOf,
} from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryHousehold,
    InventoryItem,
    InventoryLocation,
    InventoryLocationDetail,
    InventoryQr,
} from '@/types';

const props = defineProps<{
    household: InventoryHousehold;
    location: InventoryLocationDetail;
    locations: InventoryLocation[];
    categories: InventoryCategory[];
    items_for_assign: InventoryItem[];
    can: InventoryCan;
    qr: InventoryQr;
}>();

const { t, locale } = useI18n();

watchEffect(() => {
    const locationCrumbs =
        props.location.breadcrumb.length > 0
            ? props.location.breadcrumb.map((entry) => ({
                  title: entry.name,
                  href: inventoryLocationUrl(props.household.id, entry.id),
              }))
            : [
                  {
                      title: props.location.name,
                      href: inventoryLocationUrl(
                          props.household.id,
                          props.location.id,
                      ),
                  },
              ];

    setLayoutProps({
        breadcrumbs: [
            {
                title: t('sidebar.inventory'),
                href: inventoryUrl(props.household.id),
            },
            ...locationCrumbs,
        ],
    });
});

const activeTab = ref('summary');
const copied = ref(false);
const labelOpen = ref(false);
const formOpen = ref(false);
const formEditing = ref<InventoryLocation | null>(null);
const formParentId = ref<string | null>(null);
const moveOpen = ref(false);
const assignOpen = ref(false);
const archiveOpen = ref(false);
const archiveTarget = ref<InventoryItem | null>(null);
const moveItemOpen = ref(false);
const moveItemTarget = ref<InventoryItem | null>(null);

const children = computed(() => props.location.children ?? []);
const items = computed(() => props.location.items ?? []);
const activity = computed(() => props.location.activity ?? []);
const isRoot = computed(() => props.location.parent_id === null);
const parentEntry = computed(() =>
    props.location.breadcrumb.length > 1
        ? props.location.breadcrumb[props.location.breadcrumb.length - 2]
        : null,
);
const occupancyPercentage = computed(() => {
    const value = props.location.occupancy_percentage;

    return value === null ? null : Math.min(100, Math.max(0, Number(value)));
});

const activeItemsCount = computed(
    () =>
        items.value.filter((item) => item.lifecycle_status === 'active').length,
);
const consumableItemsCount = computed(
    () =>
        items.value.filter((item) => item.category?.kind === 'consumable')
            .length,
);
const featuredItems = computed(() => items.value.slice(0, 4));

const archiveCandidates = computed(() => {
    const map = new Map<string, InventoryItem>();

    for (const item of [...props.location.items, ...props.items_for_assign]) {
        map.set(item.id, item);
    }

    return [...map.values()];
});

const moveItemAvailable = computed(() => {
    if (!moveItemTarget.value) {
        return 0;
    }

    const content = props.location.contents.find(
        (entry) => entry.item_id === moveItemTarget.value?.id,
    );

    if (content) {
        return numberOf(content.lot_quantity);
    }

    return numberOf(moveItemTarget.value.quantity);
});

const lastReviewedLabel = computed(() =>
    props.location.last_reviewed_at
        ? formatDate(props.location.last_reviewed_at, locale.value)
        : t('inventory.detail.stats.neverReviewed'),
);

function openCreateSublocation(): void {
    formEditing.value = null;
    formParentId.value = props.location.id;
    formOpen.value = true;
}

function openEditLocation(): void {
    formEditing.value = props.location;
    formParentId.value = props.location.parent_id;
    formOpen.value = true;
}

function openArchive(item: InventoryItem): void {
    archiveTarget.value = item;
    archiveOpen.value = true;
}

function openMoveItem(item: InventoryItem): void {
    moveItemTarget.value = item;
    moveItemOpen.value = true;
}

async function copyPayload(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.qr.payload);
        copied.value = true;
        window.setTimeout(() => {
            copied.value = false;
        }, 1800);
    } catch {
        copied.value = false;
    }
}

function itemQuantityAtLocation(item: InventoryItem): string {
    const content = props.location.contents.find(
        (entry) => entry.item_id === item.id,
    );

    if (!content) {
        return `${formatQuantity(numberOf(item.total_stock || item.quantity))} ${item.unit_label}`;
    }

    const parts: string[] = [];

    if (numberOf(content.lot_quantity) > 0) {
        parts.push(
            `${formatQuantity(content.lot_quantity)} ${item.unit_label}`,
        );
    }

    if (content.units_count > 0) {
        parts.push(
            `${content.units_count} ${t('inventory.detail.summary.unitsShort')}`,
        );
    }

    return parts.join(' + ') || `${formatQuantity(0)} ${item.unit_label}`;
}

const createItemUrl = computed(
    () =>
        `${inventoryUrl(props.household.id, 'items/create')}?location_id=${props.location.id}`,
);
</script>

<template>
    <Head :title="location.name" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:px-8"
        >
            <nav
                class="flex flex-wrap items-center gap-1 font-caption text-caption text-muted-foreground"
                :aria-label="t('inventory.detail.breadcrumbAria')"
            >
                <Link
                    :href="inventoryUrl(household.id)"
                    class="hover:text-foreground"
                >
                    {{ t('inventory.index.title') }}
                </Link>
                <span aria-hidden="true">/</span>
                <template
                    v-for="(entry, index) in location.breadcrumb"
                    :key="entry.id"
                >
                    <Link
                        v-if="index < location.breadcrumb.length - 1"
                        :href="inventoryLocationUrl(household.id, entry.id)"
                        class="hover:text-foreground"
                    >
                        {{ entry.name }}
                    </Link>
                    <span v-else class="text-foreground">
                        {{ entry.name }}
                    </span>
                    <span
                        v-if="index < location.breadcrumb.length - 1"
                        aria-hidden="true"
                    >
                        /
                    </span>
                </template>
            </nav>

            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        v-if="location.photo_url"
                        :src="location.photo_url"
                        :alt="location.name"
                        class="size-12 shrink-0 rounded-md border border-border object-cover"
                    />
                    <span
                        v-else
                        class="flex size-12 shrink-0 items-center justify-center rounded-md bg-secondary text-primary"
                    >
                        <component
                            :is="locationIcon(location.type)"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1
                                class="truncate font-headline text-headline-lg text-foreground"
                            >
                                {{ location.name }}
                            </h1>
                            <Badge variant="secondary">
                                {{ location.type_label }}
                            </Badge>
                        </div>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{
                                t('inventory.panel.objects', {
                                    count: numberOf(location.items_count),
                                })
                            }}
                            ·
                            {{
                                t('inventory.detail.stats.capacityValue', {
                                    occupied: numberOf(location.occupancy),
                                    capacity:
                                        location.capacity_slots ??
                                        t('inventory.detail.stats.noCapacity'),
                                })
                            }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="can.manage_locations && !isRoot"
                        type="button"
                        variant="outline"
                        @click="moveOpen = true"
                    >
                        <MoveRight aria-hidden="true" />
                        {{ t('inventory.detail.move') }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="labelOpen = true"
                    >
                        <QrCode aria-hidden="true" />
                        {{ t('inventory.detail.qrLabel') }}
                    </Button>
                    <Button
                        v-if="can.manage_locations"
                        type="button"
                        @click="openEditLocation"
                    >
                        <Pencil aria-hidden="true" />
                        {{ t('inventory.detail.edit') }}
                    </Button>
                </div>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8"
        >
            <section class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="flex flex-col gap-4">
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.detail.stats.objects') }}
                            </span>
                            <span
                                class="font-headline text-headline-lg text-foreground tabular-nums"
                            >
                                {{ location.items_count }}
                            </span>
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.detail.stats.capacity') }}
                            </span>
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                <template
                                    v-if="location.capacity_slots !== null"
                                >
                                    {{
                                        t(
                                            'inventory.detail.stats.occupancyValue',
                                            {
                                                percent:
                                                    occupancyPercentage ?? 0,
                                                occupied: numberOf(
                                                    location.occupancy,
                                                ),
                                                capacity: numberOf(
                                                    location.capacity_slots,
                                                ),
                                            },
                                        )
                                    }}
                                </template>
                                <template v-else>
                                    {{ t('inventory.detail.stats.noCapacity') }}
                                </template>
                            </span>
                            <Progress
                                v-if="occupancyPercentage !== null"
                                :value="occupancyPercentage"
                                class="mt-1"
                            />
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.detail.stats.sublocations') }}
                            </span>
                            <span
                                class="font-headline text-headline-lg text-foreground tabular-nums"
                            >
                                {{ location.children_count }}
                            </span>
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.detail.stats.container') }}
                            </span>
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ location.type_label }}
                            </span>
                        </div>
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-card p-4"
                        >
                            <span
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ t('inventory.detail.stats.lastReviewed') }}
                            </span>
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ lastReviewedLabel }}
                            </span>
                        </div>
                        <div
                            class="flex items-center gap-3 rounded-lg border border-border bg-card p-4"
                        >
                            <img
                                v-if="location.photo_url"
                                :src="location.photo_url"
                                :alt="location.name"
                                class="size-14 shrink-0 rounded-md border border-border object-cover"
                            />
                            <span
                                v-else
                                class="flex size-14 shrink-0 items-center justify-center rounded-md border border-dashed border-border bg-secondary/30 text-muted-foreground"
                            >
                                <Image class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.detail.photoTitle') }}
                                </p>
                                <p
                                    v-if="!location.photo_url"
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.detail.photoPlaceholder') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('inventory.detail.content.manageTitle') }}
                            </h2>
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-if="can.manage_items"
                                    as-child
                                    size="sm"
                                >
                                    <Link :href="createItemUrl">
                                        <Plus aria-hidden="true" />
                                        {{
                                            t(
                                                'inventory.detail.content.newItem',
                                            )
                                        }}
                                    </Link>
                                </Button>
                                <Button
                                    v-if="can.manage_items"
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    @click="assignOpen = true"
                                >
                                    {{
                                        t(
                                            'inventory.detail.content.addExisting',
                                        )
                                    }}
                                </Button>
                            </div>
                        </div>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{
                                t('inventory.detail.content.manageDescription')
                            }}
                        </p>
                    </div>
                </div>

                <aside class="flex flex-col gap-4">
                    <div
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <h2 class="font-label text-label-md text-foreground">
                            {{ t('inventory.detail.qrTitle') }}
                        </h2>
                        <div
                            class="flex flex-col items-center gap-2 rounded-md border border-border bg-background p-4"
                        >
                            <img
                                :src="qr.url"
                                :alt="qr.code"
                                class="size-36 rounded-md border border-border bg-white p-2"
                            />
                            <span
                                class="font-body font-mono text-body-sm text-muted-foreground"
                            >
                                {{ qr.code }}
                            </span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 rounded-md border border-border px-3 py-2"
                        >
                            <span
                                class="min-w-0 truncate font-mono text-caption text-muted-foreground"
                            >
                                {{ qr.payload }}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                @click="copyPayload"
                            >
                                <Check v-if="copied" aria-hidden="true" />
                                <Copy v-else aria-hidden="true" />
                                {{
                                    copied
                                        ? t('inventory.detail.copied')
                                        : t('inventory.detail.copy')
                                }}
                            </Button>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            @click="labelOpen = true"
                        >
                            <Printer aria-hidden="true" />
                            {{ t('inventory.detail.print') }}
                        </Button>
                    </div>
                </aside>
            </section>

            <Tabs v-model="activeTab" default-value="summary">
                <TabsList
                    class="w-full justify-start overflow-x-auto sm:w-auto"
                >
                    <TabsTrigger value="summary">
                        {{ t('inventory.detail.tabs.summary') }}
                    </TabsTrigger>
                    <TabsTrigger value="content">
                        {{
                            t('inventory.detail.tabs.content', {
                                count: items.length,
                            })
                        }}
                    </TabsTrigger>
                    <TabsTrigger value="children">
                        {{
                            t('inventory.detail.tabs.children', {
                                count: children.length,
                            })
                        }}
                    </TabsTrigger>
                    <TabsTrigger value="history">
                        {{ t('inventory.detail.tabs.history') }}
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="summary" class="mt-3">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <section
                            class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                        >
                            <div class="flex flex-col gap-1">
                                <h2
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.detail.summary.description',
                                        )
                                    }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        location.description ||
                                        t(
                                            'inventory.detail.summary.noDescription',
                                        )
                                    }}
                                </p>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('inventory.detail.summary.tags') }}
                                </span>
                                <div
                                    v-if="location.tags.length > 0"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <Badge
                                        v-for="tag in location.tags"
                                        :key="tag"
                                        variant="secondary"
                                        class="gap-1"
                                    >
                                        <Tag
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        {{ tag }}
                                    </Badge>
                                </div>
                                <span
                                    v-else
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{ t('inventory.detail.summary.noTags') }}
                                </span>
                            </div>
                            <dl class="grid gap-3 sm:grid-cols-2">
                                <div class="flex flex-col gap-0.5">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.detail.summary.parent')
                                        }}
                                    </dt>
                                    <dd
                                        class="font-body text-body-sm text-foreground"
                                    >
                                        <Link
                                            v-if="parentEntry"
                                            :href="`/households/${household.id}/inventory/locations/${parentEntry.id}`"
                                            class="text-primary hover:underline"
                                        >
                                            {{ parentEntry.name }}
                                        </Link>
                                        <span v-else>
                                            {{
                                                t(
                                                    'inventory.locationForm.parentRoot',
                                                )
                                            }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{ t('inventory.detail.summary.type') }}
                                    </dt>
                                    <dd
                                        class="font-body text-body-sm text-foreground"
                                    >
                                        {{ location.type_label }}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.detail.summary.capacity',
                                            )
                                        }}
                                    </dt>
                                    <dd
                                        class="font-body text-body-sm text-foreground"
                                    >
                                        <template
                                            v-if="
                                                location.capacity_slots !== null
                                            "
                                        >
                                            {{
                                                t(
                                                    'inventory.detail.summary.capacitySpaces',
                                                    {
                                                        occupied: numberOf(
                                                            location.occupancy,
                                                        ),
                                                        capacity: numberOf(
                                                            location.capacity_slots,
                                                        ),
                                                    },
                                                )
                                            }}
                                        </template>
                                        <template v-else>
                                            {{
                                                t(
                                                    'inventory.detail.summary.noCapacity',
                                                )
                                            }}
                                        </template>
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.detail.summary.lastReviewed',
                                            )
                                        }}
                                    </dt>
                                    <dd
                                        class="font-body text-body-sm text-foreground"
                                    >
                                        {{ lastReviewedLabel }}
                                    </dd>
                                </div>
                            </dl>
                            <div
                                class="grid grid-cols-3 gap-2 border-t border-border pt-3"
                            >
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.detail.summary.counts')
                                        }}
                                    </span>
                                    <span
                                        class="font-title text-title-md text-foreground tabular-nums"
                                    >
                                        {{ location.items_count }}
                                    </span>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t('inventory.detail.summary.active')
                                        }}
                                    </span>
                                    <span
                                        class="font-title text-title-md text-foreground tabular-nums"
                                    >
                                        {{ activeItemsCount }}
                                    </span>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'inventory.detail.summary.consumables',
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-title text-title-md text-foreground tabular-nums"
                                    >
                                        {{ consumableItemsCount }}
                                    </span>
                                </div>
                            </div>
                        </section>

                        <section
                            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <h2
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('inventory.detail.summary.featured') }}
                                </h2>
                                <Button
                                    v-if="items.length > 0"
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    @click="activeTab = 'content'"
                                >
                                    {{
                                        t('inventory.detail.summary.viewAll', {
                                            count: items.length,
                                        })
                                    }}
                                </Button>
                            </div>
                            <div
                                v-if="featuredItems.length > 0"
                                class="flex flex-col divide-y divide-border"
                            >
                                <div
                                    v-for="item in featuredItems"
                                    :key="item.id"
                                    class="flex items-center gap-3 py-2 first:pt-0 last:pb-0"
                                >
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                                    >
                                        <component
                                            :is="
                                                inventoryIcon(
                                                    item.category?.icon,
                                                )
                                            "
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ item.name }}
                                        </p>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ item.category?.name ?? '—' }} ·
                                            {{ itemQuantityAtLocation(item) }}
                                        </p>
                                    </div>
                                    <Button as-child variant="ghost" size="xs">
                                        <Link
                                            :href="
                                                inventoryItemUrl(
                                                    household.id,
                                                    item.id,
                                                )
                                            "
                                        >
                                            <ArrowUpRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.detail.content.empty') }}
                            </p>
                        </section>
                    </div>
                </TabsContent>

                <TabsContent value="content" class="mt-3">
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t('inventory.detail.content.title', {
                                            count: items.length,
                                        })
                                    }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.detail.content.description',
                                        )
                                    }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-if="can.manage_items"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="assignOpen = true"
                                >
                                    {{
                                        t(
                                            'inventory.detail.content.addExisting',
                                        )
                                    }}
                                </Button>
                                <Button
                                    v-if="can.manage_items"
                                    as-child
                                    size="sm"
                                >
                                    <Link :href="createItemUrl">
                                        <Plus aria-hidden="true" />
                                        {{
                                            t(
                                                'inventory.detail.content.newItem',
                                            )
                                        }}
                                    </Link>
                                </Button>
                            </div>
                        </div>

                        <div
                            v-if="items.length === 0"
                            class="rounded-md border border-dashed border-border px-4 py-6 text-center"
                        >
                            <p
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('inventory.detail.content.empty') }}
                            </p>
                        </div>

                        <div
                            v-else
                            class="flex flex-col divide-y divide-border"
                        >
                            <div
                                v-for="item in items"
                                :key="item.id"
                                class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                                    >
                                        <component
                                            :is="
                                                inventoryIcon(
                                                    item.category?.icon,
                                                )
                                            "
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ item.name }}
                                        </p>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ item.category?.name ?? '—' }} ·
                                            {{ itemQuantityAtLocation(item) }}
                                        </p>
                                        <ItemStatusBadges
                                            :item="item"
                                            class="mt-1"
                                        />
                                    </div>
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Button
                                        as-child
                                        variant="outline"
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
                                            <ArrowUpRight aria-hidden="true" />
                                            {{
                                                t(
                                                    'inventory.detail.content.viewDetail',
                                                )
                                            }}
                                        </Link>
                                    </Button>
                                    <template
                                        v-if="
                                            can.manage_items &&
                                            item.lifecycle_status === 'active'
                                        "
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="xs"
                                            @click="openMoveItem(item)"
                                        >
                                            {{
                                                t(
                                                    'inventory.detail.content.move',
                                                )
                                            }}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="xs"
                                            class="text-muted-foreground hover:text-destructive"
                                            @click="openArchive(item)"
                                        >
                                            {{
                                                t(
                                                    'inventory.detail.content.archive',
                                                )
                                            }}
                                        </Button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </section>
                </TabsContent>

                <TabsContent value="children" class="mt-3">
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3"
                        >
                            <div>
                                <h2
                                    class="font-title text-title-md text-foreground"
                                >
                                    {{
                                        t('inventory.detail.children.title', {
                                            count: children.length,
                                        })
                                    }}
                                </h2>
                                <p
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'inventory.detail.children.description',
                                            { name: location.name },
                                        )
                                    }}
                                </p>
                            </div>
                            <Button
                                v-if="can.manage_locations"
                                type="button"
                                size="sm"
                                @click="openCreateSublocation"
                            >
                                <Plus aria-hidden="true" />
                                {{ t('inventory.detail.children.create') }}
                            </Button>
                        </div>

                        <div
                            v-if="children.length > 0"
                            class="grid gap-3 sm:grid-cols-2"
                        >
                            <Link
                                v-for="child in children"
                                :key="child.id"
                                :href="`/households/${household.id}/inventory/locations/${child.id}`"
                                class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3 transition-colors hover:border-primary/40"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                                    >
                                        <component
                                            :is="locationIcon(child.type)"
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ child.name }}
                                        </p>
                                        <p
                                            class="truncate font-caption text-caption text-muted-foreground"
                                        >
                                            {{ child.type_label }} ·
                                            {{
                                                t('inventory.panel.objects', {
                                                    count: numberOf(
                                                        child.items_count,
                                                    ),
                                                })
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <Badge variant="secondary">
                                    {{ t('inventory.detail.children.open') }}
                                </Badge>
                            </Link>
                        </div>
                        <Empty v-else variant="dashed">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Plus class="size-4" />
                                </EmptyMedia>
                                <EmptyTitle>
                                    {{ t('inventory.detail.children.empty') }}
                                </EmptyTitle>
                                <EmptyDescription>
                                    {{
                                        t(
                                            'inventory.detail.children.description',
                                            { name: location.name },
                                        )
                                    }}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    </section>
                </TabsContent>

                <TabsContent value="history" class="mt-3">
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('inventory.detail.history.title') }}
                        </h2>
                        <div
                            v-if="activity.length > 0"
                            class="flex flex-col divide-y divide-border"
                        >
                            <div
                                v-for="entry in activity"
                                :key="entry.id"
                                class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0"
                            >
                                <p
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ entry.description ?? entry.type }}
                                </p>
                                <p
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    <template v-if="entry.actor">
                                        {{
                                            t('inventory.detail.history.by', {
                                                name: entry.actor.name,
                                            })
                                        }}
                                        ·
                                    </template>
                                    {{
                                        formatDateTime(entry.created_at, locale)
                                    }}
                                </p>
                            </div>
                        </div>
                        <p
                            v-else
                            class="rounded-md border border-dashed border-border px-4 py-6 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.detail.history.empty') }}
                        </p>
                    </section>
                </TabsContent>
            </Tabs>
        </main>
    </div>

    <LocationFormModal
        v-model:open="formOpen"
        :household-id="household.id"
        :locations="locations"
        :location="formEditing"
        :parent-id="formParentId"
    />

    <LocationMoveModal
        v-model:open="moveOpen"
        :household-id="household.id"
        :location="location"
        :locations="locations"
    />

    <LocationLabelModal
        v-model:open="labelOpen"
        :name="location.name"
        :qr="qr"
    />

    <LocationAssignModal
        v-model:open="assignOpen"
        :household-id="household.id"
        :location-id="location.id"
        :location-name="location.name"
        :items="items_for_assign"
    />

    <ArchiveItemModal
        v-model:open="archiveOpen"
        :household-id="household.id"
        :item="archiveTarget"
        :candidates="archiveCandidates"
    />

    <MoveItemModal
        v-model:open="moveItemOpen"
        :household-id="household.id"
        :item="moveItemTarget"
        :locations="locations"
        :from-location-id="location.id"
        :available-quantity="moveItemAvailable"
    />
</template>
