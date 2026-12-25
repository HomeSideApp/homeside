<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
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
import {
    createInventoryItemFromWeb,
    INVENTORY_COMPONENT_RELATION_TYPES,
    INVENTORY_CONSUMABLE_RELATION_TYPES,
    INVENTORY_UNITS,
    inventoryItemUrl,
    inventoryUrl,
    postInventoryWebAction,
} from '@/lib/inventory';
import type { InventoryCategory, InventoryLocation } from '@/types';

const NONE_VALUE = '__none__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        categories: InventoryCategory[];
        locations: InventoryLocation[];
        mode?: 'component' | 'consumable';
    }>(),
    {
        mode: 'component',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    linked: [];
}>();

const { t } = useI18n();

const name = ref('');
const categoryId = ref('');
const locationId = ref('');
const quantity = ref('1');
const unit = ref('unit');
const relationType = ref('part_of');
const replacementInterval = ref('');
const processing = ref(false);
const error = ref<string | null>(null);

const typeOptions = computed(() =>
    props.mode === 'consumable'
        ? INVENTORY_CONSUMABLE_RELATION_TYPES
        : INVENTORY_COMPONENT_RELATION_TYPES,
);

watch(
    () => [props.open, props.mode] as const,
    ([open, mode]) => {
        if (!open) {
            return;
        }

        name.value = '';
        categoryId.value = '';
        locationId.value = '';
        quantity.value = '1';
        unit.value = 'unit';
        relationType.value = mode === 'consumable' ? 'consumable' : 'part_of';
        replacementInterval.value = '';
        error.value = null;
        processing.value = false;
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

async function submit(): Promise<void> {
    if (name.value.trim() === '') {
        error.value = t('inventory.relations.newItemNameRequired');

        return;
    }

    processing.value = true;
    error.value = null;

    try {
        const created = await createInventoryItemFromWeb(
            inventoryUrl(props.householdId, 'items'),
            {
                name: name.value.trim(),
                category_id: categoryId.value || null,
                location_id: locationId.value || null,
                quantity: quantity.value === '' ? 1 : Number(quantity.value),
                unit: unit.value,
            },
        );

        if (!created.ok || created.itemId === null) {
            error.value = t('inventory.relations.newItemCreateFailed');

            return;
        }

        const linked = await postInventoryWebAction(
            inventoryItemUrl(props.householdId, props.itemId, 'relations'),
            {
                related_item_id: created.itemId,
                type: relationType.value,
                quantity: null,
                replacement_interval_days:
                    props.mode === 'consumable' &&
                    replacementInterval.value !== ''
                        ? Number(replacementInterval.value)
                        : null,
                notes: null,
            },
        );

        if (!linked.ok) {
            error.value =
                linked.errors.form ??
                linked.errors.related_item_id ??
                t('inventory.relations.newItemCreateFailed');

            return;
        }

        emit('linked');
        close();
        router.reload();
    } catch {
        error.value = t('inventory.relations.newItemCreateFailed');
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        mode === 'consumable'
                            ? t('inventory.relations.createConsumableTitle')
                            : t('inventory.relations.createComponentTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.relations.createDescription') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="new-linked-name">
                        {{ t('inventory.form.name') }} *
                    </Label>
                    <Input
                        id="new-linked-name"
                        v-model="name"
                        maxlength="255"
                        :placeholder="t('inventory.form.namePlaceholder')"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="new-linked-category">
                            {{ t('inventory.form.category') }}
                        </Label>
                        <Select
                            :model-value="categoryId || NONE_VALUE"
                            @update:model-value="
                                (value) =>
                                    (categoryId =
                                        String(value) === NONE_VALUE
                                            ? ''
                                            : String(value))
                            "
                        >
                            <SelectTrigger id="new-linked-category">
                                <SelectValue
                                    :placeholder="
                                        t('inventory.form.noCategory')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE_VALUE">
                                    {{ t('inventory.form.noCategory') }}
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
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="new-linked-location">
                            {{ t('inventory.form.location') }}
                        </Label>
                        <Select
                            :model-value="locationId || NONE_VALUE"
                            @update:model-value="
                                (value) =>
                                    (locationId =
                                        String(value) === NONE_VALUE
                                            ? ''
                                            : String(value))
                            "
                        >
                            <SelectTrigger id="new-linked-location">
                                <SelectValue
                                    :placeholder="
                                        t('inventory.form.noLocation')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NONE_VALUE">
                                    {{ t('inventory.form.noLocation') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="location in locations"
                                    :key="location.id"
                                    :value="location.id"
                                >
                                    {{ location.breadcrumb_names.join(' > ') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="new-linked-quantity">
                            {{ t('inventory.form.quantity') }}
                        </Label>
                        <Input
                            id="new-linked-quantity"
                            v-model="quantity"
                            type="number"
                            min="0"
                            step="0.01"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="new-linked-unit">
                            {{ t('inventory.form.unit') }}
                        </Label>
                        <Select
                            :model-value="unit"
                            @update:model-value="
                                (value) => (unit = String(value))
                            "
                        >
                            <SelectTrigger id="new-linked-unit">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in INVENTORY_UNITS"
                                    :key="option"
                                    :value="option"
                                >
                                    {{ t(`inventory.units.${option}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="new-linked-type">
                            {{ t('inventory.relations.type') }}
                        </Label>
                        <Select
                            :model-value="relationType"
                            @update:model-value="
                                (value) => (relationType = String(value))
                            "
                        >
                            <SelectTrigger id="new-linked-type">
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
                    </div>
                    <div v-if="mode === 'consumable'" class="grid gap-1.5">
                        <Label for="new-linked-interval">
                            {{ t('inventory.relations.replacementInterval') }}
                        </Label>
                        <Input
                            id="new-linked-interval"
                            v-model="replacementInterval"
                            type="number"
                            min="1"
                            max="3650"
                        />
                    </div>
                </div>

                <InputError :message="error ?? ''" />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="close"
                >
                    {{ t('common.actions.cancel') }}
                </Button>
                <Button type="button" :disabled="processing" @click="submit">
                    {{
                        processing
                            ? t('inventory.relations.creating')
                            : t('inventory.relations.createAndLink')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
