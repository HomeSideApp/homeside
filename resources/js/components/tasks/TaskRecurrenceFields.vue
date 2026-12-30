<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { DatePicker } from '@/components/ui/date-picker';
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
    formatTaskDate,
    localTodayIso,
    numberInputValue,
    previewRecurrenceDates,
    weekdayName,
} from '@/lib/tasks';
import type {
    TaskRecurrenceDraft,
    TaskRecurrenceFrequency,
} from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: TaskRecurrenceDraft;
        errors?: Record<string, string | undefined>;
    }>(),
    {
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: TaskRecurrenceDraft];
}>();

const { t, locale } = useI18n();
const weekdays = [1, 2, 3, 4, 5, 6, 7];

const frequencyOptions = computed<
    Array<{ value: TaskRecurrenceFrequency; label: string }>
>(() => [
    { value: 'daily', label: t('tasks.recurrence.frequencies.daily') },
    { value: 'weekly', label: t('tasks.recurrence.frequencies.weekly') },
    { value: 'monthly', label: t('tasks.recurrence.frequencies.monthly') },
    { value: 'yearly', label: t('tasks.recurrence.frequencies.yearly') },
]);

const nextDates = computed(() =>
    previewRecurrenceDates(
        {
            mode: props.modelValue.mode,
            frequency: props.modelValue.frequency,
            interval: props.modelValue.interval,
            startsAt: props.modelValue.starts_at,
            weekdays: props.modelValue.weekdays,
        },
        4,
        localTodayIso(),
    ),
);

function update<K extends keyof TaskRecurrenceDraft>(
    key: K,
    value: TaskRecurrenceDraft[K],
): void {
    emit('update:modelValue', { ...props.modelValue, [key]: value });
}

function toggleWeekday(day: number): void {
    const current = props.modelValue.weekdays;
    const next = current.includes(day)
        ? current.filter((value) => value !== day)
        : [...current, day].sort((a, b) => a - b);

    update('weekdays', next);
}

function setMode(mode: 'fixed_calendar' | 'after_completion'): void {
    update('mode', mode);
}

function setFrequency(value: unknown): void {
    update('frequency', String(value) as TaskRecurrenceFrequency);
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <fieldset class="grid gap-2">
            <legend class="font-label text-label-md text-foreground">
                {{ t('tasks.form.recurrence.modeLabel') }}
            </legend>
            <label
                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background p-3"
                :class="
                    modelValue.mode === 'fixed_calendar'
                        ? 'border-primary bg-secondary/40'
                        : undefined
                "
            >
                <input
                    type="radio"
                    name="recurrence-mode"
                    value="fixed_calendar"
                    class="mt-1 accent-primary"
                    :checked="modelValue.mode === 'fixed_calendar'"
                    @change="setMode('fixed_calendar')"
                />
                <span class="flex flex-col">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('tasks.form.recurrence.fixedTitle') }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.form.recurrence.fixedDesc') }}
                    </span>
                </span>
            </label>
            <label
                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background p-3"
                :class="
                    modelValue.mode === 'after_completion'
                        ? 'border-primary bg-secondary/40'
                        : undefined
                "
            >
                <input
                    type="radio"
                    name="recurrence-mode"
                    value="after_completion"
                    class="mt-1 accent-primary"
                    :checked="modelValue.mode === 'after_completion'"
                    @change="setMode('after_completion')"
                />
                <span class="flex flex-col">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('tasks.form.recurrence.afterTitle') }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.form.recurrence.afterDesc') }}
                    </span>
                </span>
            </label>
        </fieldset>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <Label for="task-recurrence-frequency">
                    {{ t('tasks.form.recurrence.patternLabel') }}
                </Label>
                <Select
                    :model-value="modelValue.frequency"
                    @update:model-value="setFrequency"
                >
                    <SelectTrigger id="task-recurrence-frequency">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in frequencyOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <p
                    v-if="errors['recurrence.frequency'] ?? errors.recurrence"
                    class="font-body text-body-sm text-destructive"
                >
                    {{ errors['recurrence.frequency'] ?? errors.recurrence }}
                </p>
            </div>

            <div class="grid gap-1.5">
                <Label for="task-recurrence-interval">
                    {{ t('tasks.form.recurrence.intervalBefore') }}
                </Label>
                <div class="flex items-center gap-2">
                    <Input
                        id="task-recurrence-interval"
                        :model-value="numberInputValue(modelValue.interval)"
                        type="number"
                        min="1"
                        max="365"
                        class="w-24"
                        @update:model-value="
                            (value) =>
                                update('interval', numberInputValue(value))
                        "
                    />
                    <span class="font-body text-body-sm text-muted-foreground">
                        {{
                            t(
                                `tasks.form.recurrence.intervalUnits.${modelValue.frequency}`,
                            )
                        }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid gap-1.5 sm:max-w-xs">
            <Label for="task-recurrence-start">
                {{ t('tasks.form.recurrence.startLabel') }}
            </Label>
            <DatePicker
                id="task-recurrence-start"
                :model-value="modelValue.starts_at"
                @update:model-value="(value) => update('starts_at', value)"
            />
        </div>

        <div v-if="modelValue.frequency === 'weekly'" class="grid gap-2">
            <span class="font-label text-label-md text-foreground">
                {{ t('tasks.form.recurrence.weekdaysLabel') }}
            </span>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="day in weekdays"
                    :key="day"
                    type="button"
                    class="h-9 min-w-10 rounded-full border px-3 font-caption text-caption capitalize transition-colors"
                    :class="
                        modelValue.weekdays.includes(day)
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border bg-background text-muted-foreground hover:bg-secondary'
                    "
                    :aria-pressed="modelValue.weekdays.includes(day)"
                    @click="toggleWeekday(day)"
                >
                    {{ weekdayName(locale, day).slice(0, 3).toUpperCase() }}
                </button>
            </div>
        </div>

        <section
            class="flex flex-col gap-2 rounded-md border border-border bg-background p-3"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="font-label text-label-md text-foreground">
                    {{ t('tasks.form.recurrence.nextDatesTitle') }}
                </h4>
                <span class="font-caption text-caption text-muted-foreground">
                    {{
                        modelValue.mode === 'fixed_calendar'
                            ? t('tasks.form.recurrence.nextDatesFixedHint')
                            : t('tasks.form.recurrence.nextDatesAfterHint')
                    }}
                </span>
            </div>
            <div v-if="nextDates.length > 0" class="flex flex-wrap gap-2">
                <span
                    v-for="date in nextDates"
                    :key="date"
                    class="rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-secondary-foreground"
                >
                    {{ formatTaskDate(date, locale) }}
                </span>
            </div>
            <p v-else class="font-body text-body-sm text-muted-foreground">
                {{ t('tasks.form.recurrence.noDates') }}
            </p>
        </section>
    </div>
</template>
