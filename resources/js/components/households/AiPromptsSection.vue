<script setup lang="ts">
import { Receipt, Sparkles, Utensils } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import PromptField from '@/components/admin/PromptField.vue';
import type { AiModulePrompts, AiPromptCategory } from '@/types';

const props = withDefaults(
    defineProps<{
        title: string;
        description: string;
        modulesDescription: string;
        placeholders: {
            global: string;
            economy: string;
            recipes: string;
            general: string;
        };
        globalError?: string | null;
        moduleErrors?: Partial<Record<AiPromptCategory, string | null>>;
        disabled?: boolean;
    }>(),
    {
        globalError: null,
        moduleErrors: () => ({}),
        disabled: false,
    },
);

const globalPrompt = defineModel<string | null>('globalPrompt', {
    required: true,
});
const modulePrompts = defineModel<AiModulePrompts>('modulePrompts', {
    required: true,
});

const { t } = useI18n();

const categories = computed<
    Array<{
        key: AiPromptCategory;
        labelKey: string;
        placeholder: string;
        icon: typeof Receipt;
    }>
>(() => [
    {
        key: 'economy',
        labelKey: 'ai.prompts.economyLabel',
        placeholder: props.placeholders.economy,
        icon: Receipt,
    },
    {
        key: 'recipes',
        labelKey: 'ai.prompts.recipesLabel',
        placeholder: props.placeholders.recipes,
        icon: Utensils,
    },
    {
        key: 'general',
        labelKey: 'ai.prompts.generalLabel',
        placeholder: props.placeholders.general,
        icon: Sparkles,
    },
]);

function updateModulePrompt(
    category: AiPromptCategory,
    value: string | null,
): void {
    modulePrompts.value = {
        ...modulePrompts.value,
        [category]: value,
    };
}
</script>

<template>
    <section class="flex flex-col gap-6">
        <div class="flex max-w-prose flex-col gap-1">
            <h2 class="font-title text-title-md text-foreground">
                {{ title }}
            </h2>
            <p class="font-body text-body-sm text-pretty text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <PromptField
            v-model="globalPrompt"
            :label="t('ai.prompts.globalLabel')"
            :placeholder="placeholders.global"
            :error="globalError"
            :disabled="disabled"
            :rows="3"
        />

        <div class="flex flex-col gap-4 pt-2">
            <p class="font-body text-body-sm text-muted-foreground">
                {{ modulesDescription }}
            </p>

            <div class="flex flex-col gap-4">
                <PromptField
                    v-for="category in categories"
                    :key="category.key"
                    :model-value="modulePrompts[category.key]"
                    :label="t(category.labelKey)"
                    :placeholder="category.placeholder"
                    :error="moduleErrors[category.key]"
                    :disabled="disabled"
                    :rows="2"
                    @update:model-value="
                        (value) => updateModulePrompt(category.key, value)
                    "
                >
                    <template #label>
                        <component
                            :is="category.icon"
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ t(category.labelKey) }}
                    </template>
                </PromptField>
            </div>
        </div>
    </section>
</template>
