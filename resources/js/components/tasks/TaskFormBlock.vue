<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

const props = withDefaults(
    defineProps<{
        open: boolean;
        active?: boolean;
        configured?: boolean;
        title: string;
        description?: string | null;
        summary?: string | null;
        countLabel?: string | null;
    }>(),
    {
        active: false,
        configured: false,
        description: null,
        summary: null,
        countLabel: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    activate: [];
}>();

const { t } = useI18n();

function toggle(): void {
    if (!props.active) {
        emit('activate');

        return;
    }

    emit('update:open', !props.open);
}

const actionLabel = (): string => {
    if (!props.active) {
        return t('tasks.form.addBlock');
    }

    return props.open ? t('tasks.form.hideBlock') : t('tasks.form.showBlock');
};
</script>

<template>
    <section
        class="flex flex-col rounded-lg border border-border bg-card"
        :data-block="title"
    >
        <div
            class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-title-sm font-title text-foreground">
                        {{ title }}
                    </h3>
                    <Badge
                        v-if="configured"
                        variant="secondary"
                        class="bg-accent text-accent-foreground"
                    >
                        {{ t('tasks.form.configuredBadge') }}
                    </Badge>
                    <Badge v-if="countLabel" variant="outline">
                        {{ countLabel }}
                    </Badge>
                </div>
                <p
                    v-if="description"
                    class="font-body text-body-sm text-muted-foreground"
                >
                    {{ description }}
                </p>
                <p
                    v-if="summary"
                    class="font-caption text-caption text-muted-foreground"
                >
                    {{ summary }}
                </p>
            </div>
            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="shrink-0"
                :aria-expanded="active ? open : false"
                @click="toggle"
            >
                {{ actionLabel() }}
            </Button>
        </div>

        <div
            v-if="active && open"
            class="flex flex-col gap-4 border-t border-border p-4"
        >
            <slot />
        </div>
    </section>
</template>
