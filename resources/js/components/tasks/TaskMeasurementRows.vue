<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export interface MeasurementRow {
    label: string;
    value: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: MeasurementRow[];
        labelPlaceholder?: string | null;
        valuePlaceholder?: string | null;
        error?: string | null;
    }>(),
    {
        labelPlaceholder: null,
        valuePlaceholder: null,
        error: null,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: MeasurementRow[]];
}>();

const { t } = useI18n();

function updateRow(
    index: number,
    field: keyof MeasurementRow,
    value: string,
): void {
    const next = props.modelValue.map((row, current) =>
        current === index ? { ...row, [field]: value } : { ...row },
    );

    emit('update:modelValue', next);
}

function addRow(): void {
    emit('update:modelValue', [...props.modelValue, { label: '', value: '' }]);
}

function removeRow(index: number): void {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, current) => current !== index),
    );
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <div
            v-for="(row, index) in modelValue"
            :key="index"
            class="flex flex-col gap-2 sm:flex-row sm:items-center"
        >
            <Input
                :model-value="row.label"
                :placeholder="
                    labelPlaceholder ?? t('tasks.finalize.measurementLabel')
                "
                :aria-label="t('tasks.finalize.measurementLabel')"
                @update:model-value="
                    (value) => updateRow(index, 'label', String(value))
                "
            />
            <Input
                :model-value="row.value"
                :placeholder="
                    valuePlaceholder ?? t('tasks.finalize.measurementValue')
                "
                :aria-label="t('tasks.finalize.measurementValue')"
                @update:model-value="
                    (value) => updateRow(index, 'value', String(value))
                "
            />
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                class="shrink-0"
                :aria-label="t('tasks.finalize.removeMeasurement')"
                @click="removeRow(index)"
            >
                <X aria-hidden="true" />
            </Button>
        </div>

        <div>
            <Button type="button" variant="outline" size="sm" @click="addRow">
                <Plus aria-hidden="true" />
                {{ t('tasks.finalize.addMeasurement') }}
            </Button>
        </div>

        <p
            v-if="error"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>
