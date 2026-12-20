<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { ROLE_ICONS } from './roleIcons';

withDefaults(defineProps<{ disabled?: boolean }>(), { disabled: false });

const model = defineModel<string | null>({ default: null });

const { t } = useI18n();
</script>

<template>
    <fieldset class="flex flex-col gap-2" :disabled="disabled">
        <legend class="font-label text-label-md text-foreground">
            {{ t('admin.roles.icon') }}
        </legend>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="option in ROLE_ICONS"
                :key="option.key"
                type="button"
                :aria-pressed="model === option.key"
                :aria-label="t(option.labelKey)"
                :title="t(option.labelKey)"
                class="flex size-16 flex-col items-center justify-center gap-1 rounded-md border font-caption text-caption transition-colors disabled:pointer-events-none disabled:opacity-60"
                :class="
                    model === option.key
                        ? 'border-primary bg-primary/10 text-primary'
                        : 'border-border bg-background text-muted-foreground hover:bg-secondary'
                "
                @click="model = option.key"
            >
                <component
                    :is="option.icon"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                />
                <span class="max-w-full truncate">{{
                    t(option.labelKey)
                }}</span>
            </button>

            <button
                type="button"
                :aria-pressed="model === null"
                class="flex h-16 min-w-16 items-center justify-center rounded-md border px-3 font-caption text-caption transition-colors disabled:pointer-events-none disabled:opacity-60"
                :class="
                    model === null
                        ? 'border-primary bg-primary/10 text-primary'
                        : 'border-border bg-background text-muted-foreground hover:bg-secondary'
                "
                @click="model = null"
            >
                {{ t('admin.roles.noIcon') }}
            </button>
        </div>
    </fieldset>
</template>
