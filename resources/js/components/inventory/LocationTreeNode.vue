<script setup lang="ts">
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { locationIcon } from '@/lib/inventory';
import type { InventoryLocation } from '@/types';

const props = defineProps<{
    node: InventoryLocation;
    selectedId: string | null;
    expandedIds: Set<string>;
    depth: number;
}>();

const emit = defineEmits<{
    toggle: [id: string];
    select: [location: InventoryLocation];
}>();

const { t } = useI18n();

const hasChildren = computed(
    () => !!props.node.children && props.node.children.length > 0,
);
const expanded = computed(() => props.expandedIds.has(props.node.id));
const selected = computed(() => props.selectedId === props.node.id);
</script>

<template>
    <div>
        <div
            class="flex items-center gap-1 rounded-md transition-colors"
            :class="
                selected
                    ? 'bg-secondary text-primary'
                    : 'text-foreground hover:bg-secondary/50'
            "
            :style="{ paddingLeft: `${depth * 12}px` }"
        >
            <button
                v-if="hasChildren"
                type="button"
                class="flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:text-foreground"
                :aria-label="
                    expanded
                        ? t('inventory.tree.collapse')
                        : t('inventory.tree.expand')
                "
                :aria-expanded="expanded"
                @click.stop="emit('toggle', node.id)"
            >
                <ChevronDown
                    v-if="expanded"
                    class="size-3.5"
                    aria-hidden="true"
                />
                <ChevronRight v-else class="size-3.5" aria-hidden="true" />
            </button>
            <span v-else class="size-6 shrink-0" aria-hidden="true" />

            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 py-1.5 pr-2 text-left"
                role="treeitem"
                :aria-selected="selected"
                @click="emit('select', node)"
            >
                <component
                    :is="locationIcon(node.type)"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                />
                <span class="min-w-0 flex-1 truncate font-body text-body-sm">
                    {{ node.name }}
                </span>
                <span
                    class="shrink-0 font-caption text-caption tabular-nums"
                    :class="selected ? 'text-primary' : 'text-muted-foreground'"
                >
                    {{ node.items_count }}
                </span>
            </button>
        </div>

        <div v-if="hasChildren && expanded" class="flex flex-col gap-0.5">
            <LocationTreeNode
                v-for="child in node.children"
                :key="child.id"
                :node="child"
                :selected-id="selectedId"
                :expanded-ids="expandedIds"
                :depth="depth + 1"
                @toggle="emit('toggle', $event)"
                @select="emit('select', $event)"
            />
        </div>
    </div>
</template>
