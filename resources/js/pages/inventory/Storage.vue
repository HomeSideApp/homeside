<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Archive,
    Boxes,
    DoorOpen,
    Package,
    Plus,
    Warehouse,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import LocationFormModal from '@/components/inventory/LocationFormModal.vue';
import LocationMoveModal from '@/components/inventory/LocationMoveModal.vue';
import LocationTree from '@/components/inventory/LocationTree.vue';
import SelectedLocationPanel from '@/components/inventory/SelectedLocationPanel.vue';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { inventoryUrl } from '@/lib/inventory';
import type {
    InventoryCan,
    InventoryCategory,
    InventoryHousehold,
    InventoryLocation,
    InventoryLocationDetail,
    InventoryStorageStats,
} from '@/types';

const props = defineProps<{
    household: InventoryHousehold;
    tree: InventoryLocation[];
    selected_location: InventoryLocationDetail | null;
    locations: InventoryLocation[];
    categories: InventoryCategory[];
    stats: InventoryStorageStats;
    can: InventoryCan;
}>();

const { t } = useI18n();

const locationFormOpen = ref(false);
const locationFormParentId = ref<string | null>(null);
const moveLocationOpen = ref(false);
const moveLocationTarget = ref<InventoryLocation | null>(null);

function selectLocation(location: InventoryLocation | null): void {
    const locationId =
        location === null || location.type === 'home' ? undefined : location.id;

    router.get(
        inventoryUrl(props.household.id, 'storage'),
        locationId ? { location_id: locationId } : {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

const kpiCards = computed(() => [
    {
        key: 'locations',
        icon: Warehouse,
        value: props.stats.locations_count,
        label: t('inventory.storage.kpis.locations'),
    },
    {
        key: 'boxes',
        icon: Boxes,
        value: props.stats.boxes_count,
        label: t('inventory.storage.kpis.boxes'),
    },
    {
        key: 'rooms',
        icon: DoorOpen,
        value: props.stats.rooms_count,
        label: t('inventory.storage.kpis.rooms'),
    },
    {
        key: 'containers',
        icon: Archive,
        value: props.stats.containers_count,
        label: t('inventory.storage.kpis.containers'),
    },
]);

function openNewLocation(parentId: string | null = null): void {
    locationFormParentId.value =
        parentId ?? props.selected_location?.id ?? null;
    locationFormOpen.value = true;
}

function openMoveLocation(location: InventoryLocation): void {
    moveLocationTarget.value = location;
    moveLocationOpen.value = true;
}
</script>

<template>
    <Head :title="t('inventory.storage.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="min-w-0">
                <h1 class="font-headline text-headline-lg text-foreground">
                    {{ t('inventory.storage.title') }}
                </h1>
                <p
                    class="max-w-2xl font-body text-body-sm text-pretty text-muted-foreground"
                >
                    {{ t('inventory.storage.description') }}
                </p>
            </div>
            <Button
                v-if="can.manage_locations"
                type="button"
                class="shrink-0"
                @click="openNewLocation()"
            >
                <Plus aria-hidden="true" />
                {{ t('inventory.storage.newLocation') }}
            </Button>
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
                        :detail-label="t('inventory.panel.openDetail')"
                        @move="openMoveLocation"
                        @add-sublocation="
                            (location) => openNewLocation(location.id)
                        "
                    />

                    <Empty v-else variant="dashed">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Package class="size-4" />
                            </EmptyMedia>
                            <EmptyTitle>
                                {{ t('inventory.storage.emptyTitle') }}
                            </EmptyTitle>
                            <EmptyDescription>
                                {{ t('inventory.storage.emptyDescription') }}
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </div>
            </div>
        </main>
    </div>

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
</template>
