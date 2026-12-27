<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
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
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import {
    dateInputValue,
    INVENTORY_INTERVAL_UNITS,
    INVENTORY_MAINTENANCE_FREQUENCIES,
    inventoryItemUrl,
} from '@/lib/inventory';
import type {
    InventoryMaintenanceTask,
    InventoryMaintenanceTaskDraft,
    InventoryMember,
} from '@/types';

const SHARED_VALUE = '__household__';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        itemId: string;
        task?: InventoryMaintenanceTask | null;
        members: InventoryMember[];
        draft?: boolean;
        draftValue?: InventoryMaintenanceTaskDraft | null;
    }>(),
    {
        task: null,
        draft: false,
        draftValue: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [];
    draftSaved: [payload: InventoryMaintenanceTaskDraft];
}>();

const { t } = useI18n();

const storeUrl = computed(() =>
    inventoryItemUrl(props.householdId, props.itemId, 'maintenance-tasks'),
);
const updateUrl = computed(() =>
    props.task ? `${storeUrl.value}/${props.task.id}` : storeUrl.value,
);

const form = useForm({
    name: '',
    frequency: 'monthly',
    interval_value: '',
    interval_unit: 'month',
    next_due_at: '',
    responsible_member_id: '',
    reminder_days_before: '7',
    notes: '',
    is_active: true,
});

const errors = computed(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const editing = computed(() =>
    props.draft ? props.draftValue !== null : props.task !== null,
);
const isCustomFrequency = computed(() => form.frequency === 'custom');

watch(
    () => [props.open, props.task?.id, props.draftValue] as const,
    ([open]) => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();

        const source = props.draft ? props.draftValue : props.task;

        if (source) {
            form.name = source.name;
            form.frequency = source.frequency;
            form.interval_value =
                source.interval_value !== null
                    ? String(source.interval_value)
                    : '';
            form.interval_unit = source.interval_unit ?? 'month';
            form.next_due_at = dateInputValue(source.next_due_at);
            form.responsible_member_id = source.responsible_member_id ?? '';
            form.reminder_days_before = String(
                source.reminder_days_before ?? 7,
            );
            form.notes = source.notes ?? '';
            form.is_active = source.is_active;
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function buildPayload(): InventoryMaintenanceTaskDraft {
    return {
        name: form.name.trim(),
        frequency: form.frequency,
        interval_value: isCustomFrequency.value
            ? Number(form.interval_value || 0)
            : null,
        interval_unit: isCustomFrequency.value ? form.interval_unit : null,
        next_due_at: form.next_due_at || null,
        responsible_member_id: form.responsible_member_id || null,
        reminder_days_before: Number(form.reminder_days_before || 7),
        notes: form.notes.trim() || null,
        is_active: form.is_active,
    };
}

function submit(): void {
    form.clearErrors();

    if (form.name.trim() === '') {
        form.setError('name', t('inventory.maintenanceModal.nameRequired'));

        return;
    }

    if (
        isCustomFrequency.value &&
        (form.interval_value === '' || Number(form.interval_value) < 1)
    ) {
        form.setError(
            'interval_value',
            t('inventory.maintenanceModal.intervalRequired'),
        );

        return;
    }

    const payload = buildPayload();

    if (props.draft) {
        emit('draftSaved', payload);
        close();

        return;
    }

    form.transform(() => ({
        ...payload,
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            close();
        },
    };

    if (editing.value) {
        form.put(updateUrl.value, options);

        return;
    }

    form.post(storeUrl.value, options);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editing
                            ? t('inventory.maintenanceModal.editTitle')
                            : t('inventory.maintenanceModal.createTitle')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('inventory.maintenanceModal.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="maintenance-name">
                        {{ t('inventory.maintenanceModal.name') }} *
                    </Label>
                    <Input
                        id="maintenance-name"
                        v-model="form.name"
                        maxlength="255"
                        :placeholder="
                            t('inventory.maintenanceModal.namePlaceholder')
                        "
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="maintenance-frequency">
                            {{ t('inventory.maintenanceModal.frequency') }} *
                        </Label>
                        <Select
                            :model-value="form.frequency"
                            @update:model-value="
                                (value) => (form.frequency = String(value))
                            "
                        >
                            <SelectTrigger id="maintenance-frequency">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="frequency in INVENTORY_MAINTENANCE_FREQUENCIES"
                                    :key="frequency"
                                    :value="frequency"
                                >
                                    {{
                                        t(
                                            `inventory.maintenanceFrequencies.${frequency}`,
                                        )
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.frequency" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="maintenance-next-due">
                            {{ t('inventory.maintenanceModal.nextDueAt') }}
                        </Label>
                        <DatePicker
                            id="maintenance-next-due"
                            v-model="form.next_due_at"
                            :aria-invalid="
                                Boolean(errors.next_due_at) || undefined
                            "
                        />
                        <InputError :message="errors.next_due_at" />
                    </div>
                </div>

                <div
                    v-if="isCustomFrequency"
                    class="grid grid-cols-2 gap-4 rounded-md border border-border bg-secondary/30 p-3"
                >
                    <div class="grid gap-1.5">
                        <Label for="maintenance-interval-value">
                            {{ t('inventory.maintenanceModal.intervalValue') }}
                        </Label>
                        <Input
                            id="maintenance-interval-value"
                            v-model="form.interval_value"
                            type="number"
                            min="1"
                            max="3650"
                        />
                        <InputError :message="errors.interval_value" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="maintenance-interval-unit">
                            {{ t('inventory.maintenanceModal.intervalUnit') }}
                        </Label>
                        <Select
                            :model-value="form.interval_unit"
                            @update:model-value="
                                (value) => (form.interval_unit = String(value))
                            "
                        >
                            <SelectTrigger id="maintenance-interval-unit">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="unit in INVENTORY_INTERVAL_UNITS"
                                    :key="unit"
                                    :value="unit"
                                >
                                    {{ t(`inventory.intervalUnits.${unit}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.interval_unit" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="maintenance-responsible">
                            {{ t('inventory.maintenanceModal.responsible') }}
                        </Label>
                        <Select
                            :model-value="
                                form.responsible_member_id || SHARED_VALUE
                            "
                            @update:model-value="
                                (value) =>
                                    (form.responsible_member_id =
                                        String(value) === SHARED_VALUE
                                            ? ''
                                            : String(value))
                            "
                        >
                            <SelectTrigger id="maintenance-responsible">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="SHARED_VALUE">
                                    {{
                                        t(
                                            'inventory.maintenanceModal.sharedHousehold',
                                        )
                                    }}
                                </SelectItem>
                                <SelectItem
                                    v-for="member in members"
                                    :key="member.id"
                                    :value="member.id"
                                >
                                    {{ member.user.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.responsible_member_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="maintenance-reminder">
                            {{ t('inventory.maintenanceModal.reminderDays') }}
                        </Label>
                        <Input
                            id="maintenance-reminder"
                            v-model="form.reminder_days_before"
                            type="number"
                            min="0"
                            max="365"
                        />
                        <InputError :message="errors.reminder_days_before" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="maintenance-notes">
                        {{ t('inventory.maintenanceModal.notes') }}
                    </Label>
                    <Textarea
                        id="maintenance-notes"
                        v-model="form.notes"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('inventory.maintenanceModal.notesPlaceholder')
                        "
                    />
                    <InputError :message="errors.notes" />
                </div>

                <label
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2.5"
                >
                    <span class="flex flex-col">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('inventory.maintenanceModal.active') }}
                        </span>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.maintenanceModal.activeHint') }}
                        </span>
                    </span>
                    <Switch
                        :checked="form.is_active"
                        @update:checked="form.is_active = $event"
                    />
                </label>

                <InputError :message="errors.task ?? errors.item" />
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
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('inventory.maintenanceModal.saving')
                            : t('inventory.maintenanceModal.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
