<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';

defineOptions({ inheritAttrs: false });

type Props = {
    open: boolean;
    title: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    processing?: boolean;
    hideConfirm?: boolean;
    error?: string | null;
};

withDefaults(defineProps<Props>(), {
    processing: false,
    hideConfirm: false,
    error: null,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();

const { t } = useI18n();
</script>

<template>
    <AlertDialog :open="open" @update:open="emit('update:open', $event)">
        <AlertDialogContent class="gap-4 p-6">
            <AlertDialogHeader class="gap-1">
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="description">
                    {{ description }}
                </AlertDialogDescription>
                <p
                    v-if="error"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ error }}
                </p>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel
                    variant="outline"
                    class="h-10 px-4"
                    :disabled="processing"
                >
                    {{ cancelLabel ?? t('common.actions.cancel') }}
                </AlertDialogCancel>
                <Button
                    v-if="!hideConfirm"
                    v-bind="$attrs"
                    type="button"
                    variant="destructive"
                    class="h-10 px-4"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel ?? t('common.actions.delete') }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
