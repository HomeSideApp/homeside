<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Link2, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CreateLinkedItemModal from '@/components/inventory/CreateLinkedItemModal.vue';
import RelationLinkModal from '@/components/inventory/RelationLinkModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    formatQuantity,
    INVENTORY_COMPONENT_RELATION_TYPES,
    INVENTORY_CONSUMABLE_RELATION_TYPES,
    inventoryItemUrl,
    numberOf,
} from '@/lib/inventory';
import type {
    InventoryCategory,
    InventoryItem,
    InventoryItemRelation,
    InventoryLocation,
} from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        itemId: string | null;
        relations: InventoryItemRelation[];
        items: InventoryItem[];
        categories?: InventoryCategory[];
        locations?: InventoryLocation[];
        mode?: 'component' | 'consumable';
        canManage?: boolean;
    }>(),
    {
        categories: () => [],
        locations: () => [],
        mode: 'component',
        canManage: true,
    },
);

const emit = defineEmits<{
    saved: [];
}>();

const { t } = useI18n();

const linkOpen = ref(false);
const createOpen = ref(false);
const pendingDelete = ref<InventoryItemRelation | null>(null);
const deleting = ref(false);

const typeSet = computed<readonly string[]>(() =>
    props.mode === 'consumable'
        ? INVENTORY_CONSUMABLE_RELATION_TYPES
        : INVENTORY_COMPONENT_RELATION_TYPES,
);

const filteredRelations = computed(() =>
    props.relations.filter((relation) => typeSet.value.includes(relation.type)),
);

const canLink = computed(() => props.canManage && props.itemId !== null);

function submitDelete(): void {
    if (!pendingDelete.value || !props.itemId) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `relations/${pendingDelete.value.id}`,
        ),
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
            onFinish: () => {
                deleting.value = false;
                pendingDelete.value = null;
            },
        },
    );
}

function relatedStock(relation: InventoryItemRelation): string {
    const item = relation.related_item;

    if (!item) {
        return '';
    }

    return `${formatQuantity(numberOf(item.total_stock))} ${item.unit_label}`;
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="font-label text-label-md text-foreground">
                    {{
                        mode === 'consumable'
                            ? t('inventory.relations.consumablesTitle')
                            : t('inventory.relations.componentsTitle')
                    }}
                </p>
                <p class="font-caption text-caption text-muted-foreground">
                    {{
                        mode === 'consumable'
                            ? t('inventory.relations.consumablesDescription')
                            : t('inventory.relations.componentsDescription')
                    }}
                </p>
            </div>
            <div v-if="canLink" class="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="linkOpen = true"
                >
                    <Link2 aria-hidden="true" />
                    {{ t('inventory.relations.linkExisting') }}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="createOpen = true"
                >
                    <Plus aria-hidden="true" />
                    {{ t('inventory.relations.createNew') }}
                </Button>
            </div>
        </div>

        <p
            v-if="itemId === null && canManage"
            class="rounded-md border border-dashed border-border px-3 py-2.5 font-caption text-caption text-muted-foreground"
        >
            {{ t('inventory.relations.saveFirst') }}
        </p>

        <p
            v-if="filteredRelations.length === 0"
            class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{
                mode === 'consumable'
                    ? t('inventory.relations.emptyConsumables')
                    : t('inventory.relations.emptyComponents')
            }}
        </p>

        <ul v-else class="grid gap-2">
            <li
                v-for="relation in filteredRelations"
                :key="relation.id"
                class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-label text-label-md text-foreground">
                            {{
                                relation.related_item?.name ??
                                t('inventory.relations.unknownItem')
                            }}
                        </p>
                        <Badge variant="secondary">
                            {{ relation.type_label }}
                        </Badge>
                    </div>
                    <p
                        class="mt-0.5 font-caption text-caption text-muted-foreground"
                    >
                        <template v-if="relation.related_item">
                            {{ relation.related_item.code }}
                            <template
                                v-if="
                                    relation.related_item.primary_location?.name
                                "
                            >
                                ·
                                {{
                                    relation.related_item.primary_location.name
                                }}
                            </template>
                            ·
                        </template>
                        <template v-if="mode === 'consumable'">
                            {{
                                t('inventory.relations.available', {
                                    stock: relatedStock(relation),
                                })
                            }}
                            <template v-if="relation.replacement_interval_days">
                                ·
                                {{
                                    t('inventory.relations.replacementEvery', {
                                        days: relation.replacement_interval_days,
                                    })
                                }}
                            </template>
                        </template>
                        <template v-else>
                            {{ formatQuantity(numberOf(relation.quantity)) }}
                            {{ t('inventory.relations.unitsShort') }}
                        </template>
                    </p>
                    <p
                        v-if="relation.notes"
                        class="mt-1 font-body text-body-sm text-muted-foreground"
                    >
                        {{ relation.notes }}
                    </p>
                </div>
                <Button
                    v-if="canManage && itemId"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('inventory.relations.remove')"
                    @click="pendingDelete = relation"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </li>
        </ul>

        <RelationLinkModal
            v-if="canLink && itemId"
            v-model:open="linkOpen"
            :household-id="householdId"
            :item-id="itemId"
            :items="items"
            :mode="mode"
            :existing-relations="relations"
            @linked="emit('saved')"
        />

        <CreateLinkedItemModal
            v-if="canLink && itemId"
            v-model:open="createOpen"
            :household-id="householdId"
            :item-id="itemId"
            :categories="categories"
            :locations="locations"
            :mode="mode"
            @linked="emit('saved')"
        />

        <Dialog
            :open="pendingDelete !== null"
            @update:open="(open) => !open && (pendingDelete = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.relations.removeTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            t('inventory.relations.removeDescription', {
                                name:
                                    pendingDelete?.related_item?.name ??
                                    t('inventory.relations.unknownItem'),
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="deleting"
                        @click="pendingDelete = null"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="submitDelete"
                    >
                        {{ t('inventory.relations.removeConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
