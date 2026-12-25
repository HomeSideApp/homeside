<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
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
import { Textarea } from '@/components/ui/textarea';
import { formatQuantity, inventoryItemUrl, numberOf } from '@/lib/inventory';
import type { InventoryItem, InventoryLocation } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        item: InventoryItem | null;
        locations: InventoryLocation[];
        fromLocationId?: string | null;
        availableQuantity?: number | null;
    }>(),
    {
        fromLocationId: null,
        availableQuantity: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    moved: [];
}>();

const { t } = useI18n();

const localError = ref<string | null>(null);

const form = useForm({
    location_id: '',
    quantity: '',
    notes: '',
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const moveUrl = computed(() =>
    props.item
        ? inventoryItemUrl(props.householdId, props.item.id, 'move')
        : '',
);

const available = computed(() => {
    if (props.availableQuantity !== null) {
        return Math.max(0, numberOf(props.availableQuantity));
    }

    return Math.max(0, numberOf(props.item?.quantity ?? 0));
});

const currentLocationLabel = computed(() => {
    if (!props.item) {
        return t('inventory.moveItem.noLocation');
    }

    if (props.item.location_breadcrumb.length > 0) {
        return props.item.location_breadcrumb.join(' > ');
    }

    return (
        props.item.primary_location?.name ?? t('inventory.moveItem.noLocation')
    );
});

const destinationOptions = computed(() =>
    props.locations.filter(
        (location) =>
            props.fromLocationId === null ||
            location.id !== props.fromLocationId,
    ),
);

const quantityValue = computed(() => numberOf(form.quantity));
const remaining = computed(() =>
    Math.max(
        0,
        Math.round((available.value - quantityValue.value) * 100) / 100,
    ),
);
const selectedDestination = computed(
    () =>
        props.locations.find((location) => location.id === form.location_id) ??
        null,
);

watch(
    () => [props.open, props.item?.id] as const,
    ([open]) => {
        if (open) {
            localError.value = null;
            form.reset();
            form.clearErrors();
            form.location_id = '';
            form.quantity = formatQuantity(available.value);
            form.notes = '';
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function setAllQuantity(): void {
    form.quantity = formatQuantity(available.value);
}

function submit(): void {
    if (!props.item) {
        return;
    }

    localError.value = null;

    if (form.location_id === '') {
        localError.value = t('inventory.moveItem.destinationRequired');

        return;
    }

    if (available.value <= 0) {
        localError.value = t('inventory.moveItem.noBulkQuantity');

        return;
    }

    if (quantityValue.value <= 0) {
        localError.value = t('inventory.moveItem.quantityRequired');

        return;
    }

    if (quantityValue.value > available.value + 0.0001) {
        localError.value = t('inventory.moveItem.quantityRequired');

        return;
    }

    form.clearErrors();
    form.transform(() => ({
        location_id: form.location_id,
        from_location_id: props.fromLocationId,
        quantity: quantityValue.value,
        notes: form.notes.trim() || null,
    })).post(moveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('moved');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('inventory.moveItem.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.moveItem.description') }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="item" class="grid gap-4">
                <div
                    class="flex flex-col gap-1 rounded-md border border-border bg-secondary/30 p-3"
                >
                    <p class="font-label text-label-md text-foreground">
                        {{ item.name }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.moveItem.available', {
                                quantity: formatQuantity(available),
                                unit: item.unit_label,
                            })
                        }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.moveItem.currentLocation') }}:
                        {{ currentLocationLabel }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="move-item-location">
                        {{ t('inventory.moveItem.destination') }}
                    </Label>
                    <Select
                        :model-value="form.location_id"
                        @update:model-value="
                            (value) => {
                                form.location_id = String(value);
                                localError = null;
                            }
                        "
                    >
                        <SelectTrigger id="move-item-location">
                            <SelectValue
                                :placeholder="
                                    t(
                                        'inventory.moveItem.destinationPlaceholder',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="location in destinationOptions"
                                :key="location.id"
                                :value="location.id"
                            >
                                {{ location.breadcrumb_names.join(' > ') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.location_id" />
                </div>

                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <Label for="move-item-quantity">
                            {{ t('inventory.moveItem.quantity') }}
                        </Label>
                        <button
                            type="button"
                            class="font-caption text-caption text-primary hover:underline"
                            @click="setAllQuantity"
                        >
                            {{
                                t('inventory.moveItem.moveAll', {
                                    quantity: formatQuantity(available),
                                })
                            }}
                        </button>
                    </div>
                    <Input
                        id="move-item-quantity"
                        v-model="form.quantity"
                        type="number"
                        min="0.01"
                        :max="available"
                        step="0.01"
                    />
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.moveItem.quantityHint', {
                                available: formatQuantity(available),
                                unit: item.unit_label,
                            })
                        }}
                    </p>
                    <InputError :message="errors.quantity" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="move-item-notes">
                        {{ t('inventory.moveItem.notes') }}
                    </Label>
                    <Textarea
                        id="move-item-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                        :placeholder="t('inventory.moveItem.notesPlaceholder')"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <div
                    v-if="selectedDestination"
                    class="flex flex-col gap-2 rounded-md border border-border bg-secondary/30 p-3"
                >
                    <p class="font-label text-label-md text-foreground">
                        {{ t('inventory.moveItem.summaryTitle') }}
                    </p>
                    <div
                        class="flex items-center gap-2 font-body text-body-sm text-muted-foreground"
                    >
                        <span class="truncate">{{ currentLocationLabel }}</span>
                        <ArrowRight
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="truncate">
                            {{
                                selectedDestination.breadcrumb_names.join(' > ')
                            }}
                        </span>
                    </div>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.moveItem.remainingNote', {
                                moved: formatQuantity(quantityValue),
                                unit: item.unit_label,
                                remaining: formatQuantity(remaining),
                            })
                        }}
                    </p>
                </div>

                <InputError :message="localError ?? errors.item ?? ''" />
                <InputError :message="errors.from_location_id" />
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('inventory.moveItem.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing || available <= 0"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.moveItem.processing')
                            : t('inventory.moveItem.confirm')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
