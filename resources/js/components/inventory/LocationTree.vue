<script setup lang="ts">
import { Home } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import LocationTreeNode from '@/components/inventory/LocationTreeNode.vue';
import { locationIcon } from '@/lib/inventory';
import type { InventoryLocation } from '@/types';

const props = defineProps<{
    nodes: InventoryLocation[];
    selectedId: string | null;
}>();

const emit = defineEmits<{
    select: [location: InventoryLocation | null];
}>();

const { t } = useI18n();

const expandedIds = ref<Set<string>>(new Set());

function collectExpandable(nodes: InventoryLocation[]): string[] {
    const ids: string[] = [];

    for (const node of nodes) {
        if (node.children && node.children.length > 0) {
            ids.push(node.id);
            ids.push(...collectExpandable(node.children));
        }
    }

    return ids;
}

watch(
    () => props.nodes,
    () => {
        const next = new Set(expandedIds.value);

        for (const id of collectExpandable(props.nodes)) {
            if (!next.has(id)) {
                next.add(id);
            }
        }

        expandedIds.value = next;
    },
    { immediate: true },
);

function collapseAll(): void {
    expandedIds.value = new Set();
}

function toggle(id: string): void {
    const next = new Set(expandedIds.value);

    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }

    expandedIds.value = next;
}

const rootNode = computed(() => props.nodes[0] ?? null);
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-label text-label-md text-foreground">
                {{ t('inventory.tree.title') }}
            </h2>
            <button
                v-if="expandedIds.size > 0"
                type="button"
                class="font-caption text-caption text-muted-foreground hover:text-foreground"
                @click="collapseAll"
            >
                {{ t('inventory.tree.collapse') }}
            </button>
        </div>

        <div v-if="nodes.length > 0" class="flex flex-col gap-0.5" role="tree">
            <LocationTreeNode
                v-for="node in nodes"
                :key="node.id"
                :node="node"
                :selected-id="selectedId"
                :expanded-ids="expandedIds"
                :depth="0"
                @toggle="toggle"
                @select="emit('select', $event)"
            />
        </div>

        <p
            v-else
            class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('inventory.tree.empty') }}
        </p>

        <button
            v-if="rootNode"
            type="button"
            class="flex items-center gap-2 rounded-md border border-border px-3 py-2 text-left font-caption text-caption text-muted-foreground transition-colors hover:bg-secondary/60 hover:text-foreground"
            :class="
                selectedId === null
                    ? 'border-primary/40 bg-secondary/60 text-foreground'
                    : ''
            "
            @click="emit('select', null)"
        >
            <Home class="size-3.5" aria-hidden="true" />
            <span>{{ t('inventory.tree.allHome') }}</span>
            <component
                :is="locationIcon(rootNode.type)"
                class="ml-auto size-3.5 opacity-60"
                aria-hidden="true"
            />
        </button>
    </div>
</template>
