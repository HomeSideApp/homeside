<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { inventoryItemUrl } from '@/lib/inventory';
import type { InventoryItemUnit, InventoryLocation } from '@/types';

const props = defineProps<{
    open: boolean;
    householdId: string;
    itemId: string;
    units: InventoryItemUnit[];
    locations: InventoryLocation[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    moved: [];
}>();

const { t } = useI18n();

const url = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'move'),
);

const form = useForm({
    location_id: '',
    notes: '',
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const selectedUnitIds = ref<string[]>([]);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        selectedUnitIds.value = [];
    },
    { immediate: true },
);

function toggleUnit(id: string, checked: boolean): void {
    if (checked) {
        if (!selectedUnitIds.value.includes(id)) {
            selectedUnitIds.value = [...selectedUnitIds.value, id];
        }

        return;
    }

    selectedUnitIds.value = selectedUnitIds.value.filter(
        (unitId) => unitId !== id,
    );
}

function close(): void {
    emit('update:open', false);
}

function submit(): void {
    form.clearErrors();
    form.transform(() => ({
        location_id: form.location_id,
        unit_ids: selectedUnitIds.value,
        notes: form.notes.trim() || null,
    })).post(url.value, {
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
                <DialogTitle>{{ t('inventory.moveUnits.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('inventory.moveUnits.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label>{{ t('inventory.moveUnits.units') }}</Label>
                    <div
                        class="max-h-52 overflow-y-auto rounded-md border border-border"
                    >
                        <p
                            v-if="units.length === 0"
                            class="px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('inventory.moveUnits.noUnits') }}
                        </p>
                        <ul v-else class="divide-y divide-border">
                            <li
                                v-for="unit in units"
                                :key="unit.id"
                                class="flex items-center gap-3 px-3 py-2"
                            >
                                <Checkbox
                                    :model-value="
                                        selectedUnitIds.includes(unit.id)
                                    "
                                    @update:model-value="
                                        (value) =>
                                            toggleUnit(unit.id, value === true)
                                    "
                                />
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate font-label text-label-md text-foreground"
                                    >
                                        {{ unit.serial_number ?? unit.qr_code }}
                                    </span>
                                    <span
                                        class="block truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{ unit.qr_code }}
                                        <template v-if="unit.location">
                                            ·
                                            {{ unit.location.name }}
                                        </template>
                                    </span>
                                </span>
                            </li>
                        </ul>
                    </div>
                    <InputError :message="errors.unit_ids" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="move-units-location">
                        {{ t('inventory.moveUnits.destination') }} *
                    </Label>
                    <Select
                        :model-value="form.location_id"
                        @update:model-value="
                            (value) => (form.location_id = String(value))
                        "
                    >
                        <SelectTrigger id="move-units-location">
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
                                v-for="location in locations"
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
                    <Label for="move-units-notes">
                        {{ t('inventory.moveItem.notes') }}
                    </Label>
                    <Textarea
                        id="move-units-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="1000"
                    />
                    <InputError :message="errors.notes" />
                </div>

                <InputError :message="errors.item ?? errors.unit_id ?? ''" />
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
                    :disabled="
                        form.processing ||
                        selectedUnitIds.length === 0 ||
                        form.location_id === ''
                    "
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.moveUnits.moving')
                            : t('inventory.moveUnits.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
