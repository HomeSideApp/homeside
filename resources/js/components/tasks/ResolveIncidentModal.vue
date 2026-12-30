<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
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
import { Textarea } from '@/components/ui/textarea';
import {
    decimalToMinor,
    localTodayIso,
    numberInputValue,
    operationalStatusLabel,
} from '@/lib/tasks';
import { resolve as resolveIncidentRoute } from '@/routes/households/tasks/incidents';
import type { IncidentOperationalStatus, IncidentRecord } from '@/types/tasks';

const props = defineProps<{
    open: boolean;
    householdId: string;
    incident: IncidentRecord | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    resolved: [];
}>();

const { t } = useI18n();

const form = useForm({
    resolution_notes: '',
    resolved_at: localTodayIso(),
    operational_status: 'working' as IncidentOperationalStatus,
    cost: '',
});

const errorsMap = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const operationalOptions = (
    ['working', 'partial', 'out_of_service'] as IncidentOperationalStatus[]
).map((status) => ({
    value: status,
    label: operationalStatusLabel(t, status),
}));

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.resolution_notes = '';
        form.resolved_at = localTodayIso();
        form.operational_status =
            props.incident?.operational_status === 'out_of_service'
                ? 'working'
                : (props.incident?.operational_status ?? 'working');
        form.cost = '';
    },
);

function close(): void {
    if (form.processing) {
        return;
    }

    emit('update:open', false);
}

function submit(): void {
    if (!props.incident) {
        return;
    }

    const costMinor = decimalToMinor(form.cost);

    form.clearErrors();
    form.transform(() => ({
        resolution_notes: form.resolution_notes.trim() || null,
        resolved_at: form.resolved_at || null,
        operational_status: form.operational_status,
        cost_minor: costMinor,
        currency: 'EUR',
    }));
    form.post(
        resolveIncidentRoute.url({
            household: props.householdId,
            incident: props.incident.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('resolved');
            },
        },
    );
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ t('tasks.incidents.detail.resolveModalTitle') }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('tasks.incidents.detail.resolveModalDescription') }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="resolve-incident-date">
                        {{ t('tasks.incidents.detail.resolvedAtLabel') }}
                    </Label>
                    <DatePicker
                        id="resolve-incident-date"
                        v-model="form.resolved_at"
                    />
                    <p
                        v-if="errorsMap.resolved_at"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ errorsMap.resolved_at }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="resolve-incident-status">
                        {{ t('tasks.incidents.detail.finalOperationalStatus') }}
                    </Label>
                    <Select v-model="form.operational_status">
                        <SelectTrigger id="resolve-incident-status">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in operationalOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="errorsMap.operational_status"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ errorsMap.operational_status }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="resolve-incident-notes">
                        {{ t('tasks.incidents.detail.resolutionNotesLabel') }}
                    </Label>
                    <Textarea
                        id="resolve-incident-notes"
                        v-model="form.resolution_notes"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t(
                                'tasks.incidents.detail.resolutionNotesPlaceholder',
                            )
                        "
                    />
                    <p
                        v-if="errorsMap.resolution_notes"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ errorsMap.resolution_notes }}
                    </p>
                </div>

                <div class="grid gap-1.5">
                    <Label for="resolve-incident-cost">
                        {{ t('tasks.incidents.detail.costLabel') }}
                    </Label>
                    <Input
                        id="resolve-incident-cost"
                        :model-value="numberInputValue(form.cost)"
                        type="number"
                        min="0"
                        step="0.01"
                        @update:model-value="
                            (value) => (form.cost = numberInputValue(value))
                        "
                    />
                    <p
                        v-if="errorsMap.cost_minor"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ errorsMap.cost_minor }}
                    </p>
                </div>

                <p
                    v-if="errorsMap.incident || errorsMap.form"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ errorsMap.incident ?? errorsMap.form }}
                </p>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ t('tasks.common.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? t('tasks.incidents.saving')
                            : t('tasks.incidents.detail.confirmResolve')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
