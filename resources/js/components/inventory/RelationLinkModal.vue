<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    formatQuantity,
    INVENTORY_COMPONENT_RELATION_TYPES,
    INVENTORY_CONSUMABLE_RELATION_TYPES,
    inventoryItemUrl,
    numberOf,
} from '@/lib/inventory';
import type {
    InventoryItem,
    InventoryItemRelation,
    InventoryRelationDraft,
} from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId?: string | null;
        items: InventoryItem[];
        mode?: 'component' | 'consumable';
        existingRelations?: InventoryItemRelation[];
        draft?: boolean;
        draftValue?: InventoryRelationDraft | null;
    }>(),
    {
        itemId: null,
        mode: 'component',
        existingRelations: () => [],
        draft: false,
        draftValue: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    linked: [];
    draftSaved: [payload: InventoryRelationDraft];
}>();

const { t } = useI18n();

const relationUrl = computed(() =>
    props.itemId
        ? inventoryItemUrl(props.householdId, props.itemId, 'relations')
        : '',
);

const typeOptions = computed(() =>
    props.mode === 'consumable'
        ? INVENTORY_CONSUMABLE_RELATION_TYPES
        : INVENTORY_COMPONENT_RELATION_TYPES,
);

const form = useForm({
    related_item_id: '',
    type: 'part_of',
    quantity: '',
    replacement_interval_days: '',
    notes: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const candidateItems = computed(() =>
    props.items.filter((item) => item.id !== props.itemId),
);

watch(
    () => [props.open, props.mode, props.draftValue] as const,
    ([open, mode]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        form.type = mode === 'consumable' ? 'consumable' : 'part_of';

        const source = props.draft ? props.draftValue : null;

        if (source) {
            form.related_item_id = source.related_item_id;
            form.type = source.type;
            form.quantity =
                source.quantity !== null ? String(source.quantity) : '';
            form.replacement_interval_days =
                source.replacement_interval_days !== null
                    ? String(source.replacement_interval_days)
                    : '';
            form.notes = source.notes ?? '';
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function itemLabel(item: InventoryItem): string {
    const parts = [item.name, item.code];

    if (item.primary_location?.name) {
        parts.push(item.primary_location.name);
    }

    parts.push(
        t('inventory.relations.stockShort', {
            quantity: formatQuantity(numberOf(item.total_stock)),
            unit: item.unit_label,
        }),
    );

    return parts.join(' · ');
}

function buildPayload(): InventoryRelationDraft {
    return {
        related_item_id: form.related_item_id,
        type: form.type,
        quantity: form.quantity === '' ? null : Number(form.quantity),
        replacement_interval_days:
            props.mode === 'consumable' && form.replacement_interval_days !== ''
                ? Number(form.replacement_interval_days)
                : null,
        notes: form.notes.trim() || null,
    };
}

function submit(): void {
    form.clearErrors();

    if (form.related_item_id === '') {
        form.setError('related_item_id', t('inventory.relations.itemRequired'));

        return;
    }

    const payload = buildPayload();

    if (props.draft) {
        emit('draftSaved', payload);
        close();

        return;
    }

    form.transform(() => payload).post(relationUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('linked');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        mode === 'consumable'
                            ? t('inventory.relations.linkConsumableTitle')
                            : t('inventory.relations.linkComponentTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        mode === 'consumable'
                            ? t('inventory.relations.linkConsumableDescription')
                            : t('inventory.relations.linkComponentDescription')
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="relation-item">
                        {{ t('inventory.relations.item') }} *
                    </Label>
                    <Select
                        :model-value="form.related_item_id"
                        @update:model-value="
                            (value) => (form.related_item_id = String(value))
                        "
                    >
                        <SelectTrigger id="relation-item">
                            <SelectValue
                                :placeholder="
                                    t('inventory.relations.itemPlaceholder')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="item in candidateItems"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ itemLabel(item) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.related_item_id" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="relation-type">
                            {{ t('inventory.relations.type') }} *
                        </Label>
                        <Select
                            :model-value="form.type"
                            @update:model-value="
                                (value) => (form.type = String(value))
                            "
                        >
                            <SelectTrigger id="relation-type">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in typeOptions"
                                    :key="type"
                                    :value="type"
                                >
                                    {{ t(`inventory.relationTypes.${type}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.type" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="relation-quantity">
                            {{ t('inventory.relations.quantity') }}
                        </Label>
                        <Input
                            id="relation-quantity"
                            v-model="form.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                        />
                        <InputError :message="errors.quantity" />
                    </div>
                </div>

                <div v-if="mode === 'consumable'" class="grid gap-1.5">
                    <Label for="relation-interval">
                        {{ t('inventory.relations.replacementInterval') }}
                    </Label>
                    <Input
                        id="relation-interval"
                        v-model="form.replacement_interval_days"
                        type="number"
                        min="1"
                        max="3650"
                        :placeholder="
                            t(
                                'inventory.relations.replacementIntervalPlaceholder',
                            )
                        "
                    />
                    <InputError :message="errors.replacement_interval_days" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="relation-notes">
                        {{ t('inventory.relations.notes') }}
                    </Label>
                    <Textarea
                        id="relation-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <InputError :message="errors.relation ?? errors.item" />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing || candidateItems.length === 0"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.relations.linking')
                            : t('inventory.relations.link')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
