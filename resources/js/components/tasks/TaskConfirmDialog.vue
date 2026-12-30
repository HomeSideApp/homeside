<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
import { performTaskAction } from '@/lib/tasks';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string | null;
        confirmLabel?: string | null;
        cancelLabel?: string | null;
        url: string;
        method?: 'post' | 'put' | 'patch' | 'delete';
        payload?: Record<string, string | number | boolean | null | undefined>;
        destructive?: boolean;
        silent?: boolean;
    }>(),
    {
        description: null,
        confirmLabel: null,
        cancelLabel: null,
        method: 'post',
        payload: () => ({}),
        destructive: false,
        silent: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

const { t } = useI18n();
const processing = ref(false);
const error = ref<string | null>(null);

watch(
    () => props.open,
    () => {
        error.value = null;
    },
);

function close(): void {
    if (processing.value) {
        return;
    }

    emit('update:open', false);
}

async function confirm(): Promise<void> {
    processing.value = true;
    error.value = null;

    if (props.silent) {
        const result = await performTaskAction(
            props.url,
            props.method,
            props.payload,
        );
        processing.value = false;

        if (!result.ok) {
            error.value =
                result.errors.form ??
                Object.values(result.errors)[0] ??
                t('tasks.errors.generic');

            return;
        }

        emit('update:open', false);
        emit('success');
        router.reload();

        return;
    }

    const options = {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
        },
        onSuccess: () => {
            emit('update:open', false);
            emit('success');
        },
        onError: (errors: Record<string, string>) => {
            error.value =
                errors.form ??
                Object.values(errors)[0] ??
                t('tasks.errors.generic');
        },
    };

    if (props.method === 'delete') {
        router.delete(props.url, options);

        return;
    }

    if (props.method === 'put') {
        router.put(props.url, props.payload, options);

        return;
    }

    if (props.method === 'patch') {
        router.patch(props.url, props.payload, options);

        return;
    }

    router.post(props.url, props.payload, options);
}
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
                    @click="close"
                >
                    {{ cancelLabel ?? t('tasks.common.cancel') }}
                </AlertDialogCancel>
                <Button
                    type="button"
                    class="h-10 px-4"
                    :variant="destructive ? 'destructive' : 'default'"
                    :disabled="processing"
                    @click="confirm"
                >
                    {{ confirmLabel ?? t('tasks.common.confirm') }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
