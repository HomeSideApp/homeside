<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Archive,
    ArrowUpRight,
    HandCoins,
    MoveRight,
    Pencil,
} from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import ItemStatusBadges from '@/components/inventory/ItemStatusBadges.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    formatQuantity,
    inventoryIcon,
    inventoryItemUrl,
    inventoryUrl,
    numberOf,
} from '@/lib/inventory';
import type { InventoryItem } from '@/types';

withDefaults(
    defineProps<{
        item: InventoryItem;
        householdId: string;
        canManage?: boolean;
        selectable?: boolean;
        selected?: boolean;
    }>(),
    {
        canManage: false,
        selectable: false,
        selected: false,
    },
);

const emit = defineEmits<{
    toggle: [itemId: string, checked: boolean];
    archive: [item: InventoryItem];
    move: [item: InventoryItem];
}>();

const { t } = useI18n();
</script>

<template>
    <article
        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 transition-colors"
        :class="selected ? 'border-primary/60 ring-1 ring-primary/30' : ''"
    >
        <div class="flex items-start gap-3">
            <Checkbox
                v-if="selectable"
                class="mt-1"
                :model-value="selected"
                :aria-label="item.name"
                @update:model-value="
                    (value) => emit('toggle', item.id, value === true)
                "
            />
            <div
                class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-secondary text-secondary-foreground"
            >
                <img
                    v-if="item.thumbnail_url"
                    :src="item.thumbnail_url"
                    :alt="item.name"
                    class="size-full object-cover"
                />
                <component
                    v-else
                    :is="inventoryIcon(item.category?.icon)"
                    class="size-5"
                    aria-hidden="true"
                />
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <h3
                        class="min-w-0 font-label text-label-md break-words text-foreground"
                    >
                        {{ item.name }}
                    </h3>
                    <span
                        class="shrink-0 font-mono text-caption text-muted-foreground"
                    >
                        {{ item.code }}
                    </span>
                </div>
                <p class="font-caption text-caption text-muted-foreground">
                    {{ item.category?.name ?? '—' }} ·
                    {{
                        formatQuantity(
                            numberOf(item.total_stock || item.quantity),
                        )
                    }}
                    {{ item.unit_label }} ·
                    {{
                        item.location_breadcrumb.length > 0
                            ? item.location_breadcrumb.join(' > ')
                            : t('inventory.item.noLocation')
                    }}
                </p>
            </div>
        </div>

        <ItemStatusBadges :item="item" />

        <div v-if="item.tags.length > 0" class="flex flex-wrap gap-1">
            <span
                v-for="tag in item.tags"
                :key="tag"
                class="rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground"
            >
                #{{ tag }}
            </span>
        </div>

        <div
            class="mt-auto flex flex-wrap items-center gap-1.5 border-t border-border pt-3"
        >
            <Button as-child variant="outline" size="xs">
                <Link :href="inventoryItemUrl(householdId, item.id)">
                    <ArrowUpRight aria-hidden="true" />
                    {{ t('inventory.index.services.detail') }}
                </Link>
            </Button>
            <Button
                v-if="
                    !item.out_of_service && item.lifecycle_status === 'active'
                "
                as-child
                variant="ghost"
                size="xs"
            >
                <Link
                    :href="`${inventoryUrl(householdId, 'loans')}?item=${item.id}`"
                >
                    <HandCoins aria-hidden="true" />
                    {{ t('inventory.index.services.loan') }}
                </Link>
            </Button>
            <template v-if="canManage && item.lifecycle_status === 'active'">
                <Button
                    type="button"
                    variant="ghost"
                    size="xs"
                    @click="emit('move', item)"
                >
                    <MoveRight aria-hidden="true" />
                    {{ t('inventory.index.services.move') }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="xs"
                    class="text-muted-foreground hover:text-destructive"
                    @click="emit('archive', item)"
                >
                    <Archive aria-hidden="true" />
                    {{ t('inventory.index.services.archive') }}
                </Button>
            </template>
            <Button v-if="canManage" as-child variant="ghost" size="xs">
                <Link :href="inventoryItemUrl(householdId, item.id, 'edit')">
                    <Pencil aria-hidden="true" />
                    {{ t('inventory.index.services.edit') }}
                </Link>
            </Button>
        </div>
    </article>
</template>
