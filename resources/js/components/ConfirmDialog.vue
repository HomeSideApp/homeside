<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';

defineOptions({ inheritAttrs: false });

type Props = {
    open: boolean;
    title: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    processing?: boolean;
};

withDefaults(defineProps<Props>(), {
    processing: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();

const { t } = useI18n();
</script>

<template>
    <AlertDialog :open="open" @update:open="emit('update:open', $event)">
        <AlertDialogContent>
            <div class="flex items-start gap-3">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-destructive/15 text-destructive"
                >
                    <AlertTriangle class="h-4 w-4" aria-hidden="true" />
                </div>
                <div class="flex min-w-0 flex-col gap-1.5">
                    <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                    <AlertDialogDescription
                        v-if="description"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ description }}
                    </AlertDialogDescription>
                </div>
            </div>
            <AlertDialogFooter>
                <AlertDialogCancel
                    variant="secondary"
                    class="h-9 px-3.5"
                    :disabled="processing"
                >
                    {{ cancelLabel ?? t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    v-bind="$attrs"
                    class="h-9 bg-destructive px-3.5 text-destructive-foreground hover:bg-destructive hover:opacity-90"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel ?? t('common.actions.delete') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
