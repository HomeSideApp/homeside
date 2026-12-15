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
            <div class="flex items-start gap-4">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                >
                    <AlertTriangle class="h-5 w-5" aria-hidden="true" />
                </div>
                <div class="flex min-w-0 flex-col gap-1.5">
                    <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                    <AlertDialogDescription v-if="description">
                        {{ description }}
                    </AlertDialogDescription>
                </div>
            </div>
            <AlertDialogFooter class="gap-3 pt-1">
                <AlertDialogCancel :disabled="processing">
                    {{ cancelLabel ?? t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    v-bind="$attrs"
                    class="bg-destructive text-destructive-foreground hover:bg-destructive hover:opacity-90"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel ?? t('common.actions.delete') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
