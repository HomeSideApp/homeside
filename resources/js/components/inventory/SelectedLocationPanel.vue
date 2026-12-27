<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, FolderPlus, MapPin, MoveRight, Tag } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import {
    inventoryLocationUrl,
    inventoryUrl,
    locationIcon,
    numberOf,
} from '@/lib/inventory';
import type { InventoryLocation, InventoryLocationDetail } from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        location: InventoryLocation | InventoryLocationDetail;
        canManageLocations?: boolean;
        detailLabel?: string;
        showAddSublocation?: boolean;
    }>(),
    {
        canManageLocations: false,
        detailLabel: undefined,
        showAddSublocation: true,
    },
);

const emit = defineEmits<{
    move: [location: InventoryLocation];
    addSublocation: [location: InventoryLocation];
}>();

const { t } = useI18n();

const isRoot = computed(() => props.location.parent_id === null);
const children = computed(() => props.location.children ?? []);
const percentage = computed(() => {
    const value = props.location.occupancy_percentage;

    return value === null ? null : Math.min(100, Math.max(0, Number(value)));
});
const detailText = computed(
    () => props.detailLabel ?? t('inventory.panel.detailQr'),
);
const sublocationLabel = computed(() =>
    t('inventory.panel.sublocations', { count: children.value.length }),
);
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-5"
    >
        <div class="flex flex-col gap-2">
            <nav
                class="flex flex-wrap items-center gap-1 font-caption text-caption text-muted-foreground"
                :aria-label="t('inventory.detail.breadcrumbAria')"
            >
                <Link
                    :href="inventoryUrl(householdId)"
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
                        :href="inventoryLocationUrl(householdId, entry.id)"
                        class="hover:text-foreground"
                    >
                        {{ entry.name }}
                    </Link>
                    <span v-else>{{ entry.name }}</span>
                    <span
                        v-if="index < location.breadcrumb.length - 1"
                        aria-hidden="true"
                    >
                        /
                    </span>
                </template>
            </nav>

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        v-if="location.photo_url"
                        :src="location.photo_url"
                        :alt="location.name"
                        class="size-11 shrink-0 rounded-md border border-border object-cover"
                    />
                    <span
                        v-else
                        class="flex size-11 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                    >
                        <component
                            :is="locationIcon(location.type)"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="truncate font-title text-title-md text-foreground"
                            >
                                {{ location.name }}
                            </h2>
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
                                t('inventory.panel.sublocations', {
                                    count: numberOf(location.children_count),
                                })
                            }}
                            <template v-if="percentage !== null">
                                ·
                                {{
                                    t('inventory.panel.occupancy', {
                                        percent: percentage,
                                    })
                                }}
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="canManageLocations && !isRoot"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="emit('move', location)"
                    >
                        <MoveRight aria-hidden="true" />
                        {{ t('inventory.panel.move') }}
                    </Button>
                    <Button as-child size="sm">
                        <Link
                            :href="
                                inventoryLocationUrl(householdId, location.id)
                            "
                        >
                            <ArrowUpRight aria-hidden="true" />
                            {{ detailText }}
                        </Link>
                    </Button>
                </div>
            </div>
        </div>

        <div v-if="percentage !== null" class="flex flex-col gap-1.5">
            <div
                class="flex items-center justify-between font-caption text-caption text-muted-foreground"
            >
                <span>
                    {{
                        t('inventory.panel.occupancyOf', {
                            percent: percentage,
                            occupied: numberOf(location.occupancy),
                            capacity: numberOf(location.capacity_slots),
                        })
                    }}
                </span>
            </div>
            <Progress :value="percentage" />
        </div>

        <p
            v-if="location.description"
            class="font-body text-body-sm text-muted-foreground"
        >
            {{ location.description }}
        </p>

        <div
            v-if="location.tags && location.tags.length > 0"
            class="flex flex-wrap gap-1.5"
        >
            <Badge
                v-for="tag in location.tags"
                :key="tag"
                variant="secondary"
                class="gap-1"
            >
                <Tag class="size-3" aria-hidden="true" />
                {{ tag }}
            </Badge>
        </div>

        <div class="flex flex-col gap-2.5 border-t border-border pt-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-label text-label-md text-foreground">
                    {{ t('inventory.panel.sublocationsTitle') }}
                    <span class="text-muted-foreground">
                        ({{ children.length }})
                    </span>
                </h3>
                <Button
                    v-if="canManageLocations && showAddSublocation"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="emit('addSublocation', location)"
                >
                    <FolderPlus aria-hidden="true" />
                    {{ t('inventory.panel.addSublocation') }}
                </Button>
            </div>

            <div v-if="children.length > 0" class="grid gap-2 sm:grid-cols-2">
                <Link
                    v-for="child in children"
                    :key="child.id"
                    :href="inventoryLocationUrl(householdId, child.id)"
                    class="flex flex-col gap-1.5 rounded-md border border-border bg-background p-3 transition-colors hover:border-primary/40"
                >
                    <div class="flex items-center gap-2">
                        <component
                            :is="locationIcon(child.type)"
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span
                            class="min-w-0 flex-1 truncate font-label text-label-md text-foreground"
                        >
                            {{ child.name }}
                        </span>
                    </div>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('inventory.panel.objects', {
                                count: numberOf(child.items_count),
                            })
                        }}
                        <template v-if="child.occupancy_percentage !== null">
                            ·
                            {{
                                t('inventory.panel.occupancy', {
                                    percent: child.occupancy_percentage,
                                })
                            }}
                        </template>
                    </span>
                </Link>
            </div>
            <p
                v-else
                class="rounded-md border border-dashed border-border px-3 py-3 font-body text-body-sm text-muted-foreground"
            >
                {{ t('inventory.panel.noSublocations') }}
            </p>
            <p
                v-if="children.length > 0"
                class="flex items-center gap-1.5 font-caption text-caption text-muted-foreground"
            >
                <MapPin class="size-3.5" aria-hidden="true" />
                {{ sublocationLabel }}
            </p>
        </div>
    </section>
</template>
