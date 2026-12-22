<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Field, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';

const props = withDefaults(
    defineProps<{
        label: string;
        placeholder?: string;
        error?: string | null;
        rows?: number;
        disabled?: boolean;
        maxLength?: number;
        ariaLabel?: string;
    }>(),
    {
        placeholder: '',
        error: null,
        rows: 3,
        disabled: false,
        maxLength: 8000,
        ariaLabel: undefined,
    },
);

const modelValue = defineModel<string | null>('modelValue', {
    required: true,
});

const emit = defineEmits<{
    blur: [];
}>();

const { t } = useI18n();

const length = computed(() => (modelValue.value ?? '').length);
const overLimit = computed(() => length.value > props.maxLength);
</script>

<template>
    <Field :error="error" :disabled="disabled">
        <FieldLabel>
            <slot name="label">{{ label }}</slot>
        </FieldLabel>
        <Textarea
            :model-value="modelValue ?? ''"
            :rows="rows"
            :disabled="disabled"
            :placeholder="placeholder"
            :aria-label="ariaLabel ?? label"
            :aria-invalid="Boolean(error) || overLimit"
            :class="{
                'border-destructive': Boolean(error) || overLimit,
            }"
            @update:model-value="
                (value: string | number) => (modelValue = String(value))
            "
            @blur="emit('blur')"
        />
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-caption text-caption text-muted-foreground">
                {{ t('ai.prompts.limitHint', { max: maxLength }) }}
            </span>
            <span
                class="font-caption text-caption tabular-nums"
                :class="
                    overLimit ? 'text-destructive' : 'text-muted-foreground'
                "
            >
                {{ length }} / {{ maxLength }}
            </span>
        </div>
    </Field>
</template>
