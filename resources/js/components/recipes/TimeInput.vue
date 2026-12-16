<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    modelValue: number | null;
    label?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: number | null];
}>();

const { t } = useI18n();

const hours = computed({
    get: () => {
        if (props.modelValue == null) {
            return null;
        }

        return Math.floor(props.modelValue / 3600) || null;
    },
    set: (val: number | null) => {
        emitValue(val, minutes.value, seconds.value);
    },
});

const minutes = computed({
    get: () => {
        if (props.modelValue == null) {
            return null;
        }

        return Math.floor((props.modelValue % 3600) / 60) || null;
    },
    set: (val: number | null) => {
        emitValue(hours.value, val, seconds.value);
    },
});

const seconds = computed({
    get: () => {
        if (props.modelValue == null) {
            return null;
        }

        return props.modelValue % 60 || null;
    },
    set: (val: number | null) => {
        emitValue(hours.value, minutes.value, val);
    },
});

function fieldLabel(unit: string): string {
    return props.label ? `${props.label} — ${unit}` : unit;
}

function emitValue(h: number | null, m: number | null, s: number | null): void {
    const hVal = h ?? 0;
    const mVal = m ?? 0;
    const sVal = s ?? 0;
    const total = hVal * 3600 + mVal * 60 + sVal;
    emit('update:modelValue', total > 0 ? total : null);
}
</script>

<template>
    <div class="grid grid-cols-3 gap-2">
        <Input
            :model-value="hours ?? undefined"
            type="number"
            min="0"
            max="23"
            class="h-9 px-2 tabular-nums"
            :aria-label="fieldLabel(t('recipes.form.hours'))"
            @update:model-value="
                (val: string | number) => {
                    hours = val ? Number(val) : null;
                }
            "
        />
        <Input
            :model-value="minutes ?? undefined"
            type="number"
            min="0"
            max="59"
            class="h-9 px-2 tabular-nums"
            :aria-label="fieldLabel(t('recipes.form.minutes'))"
            @update:model-value="
                (val: string | number) => {
                    minutes = val ? Number(val) : null;
                }
            "
        />
        <Input
            :model-value="seconds ?? undefined"
            type="number"
            min="0"
            max="59"
            class="h-9 px-2 tabular-nums"
            :aria-label="fieldLabel(t('recipes.form.seconds'))"
            @update:model-value="
                (val: string | number) => {
                    seconds = val ? Number(val) : null;
                }
            "
        />
    </div>
</template>
