<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { localTodayIso, performTaskAction } from '@/lib/tasks';
import { complete as completeTaskRoute } from '@/routes/households/tasks';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        taskId: string;
        occurrenceId?: string | null;
        taskTitle?: string | null;
        defaultDate?: string | null;
    }>(),
    {
        occurrenceId: null,
        taskTitle: null,
        defaultDate: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    completed: [];
}>();

const { t } = useI18n();
const completedAt = ref(localTodayIso());
const notes = ref('');
const processing = ref(false);
const error = ref<string | null>(null);

const completeUrl = computed(() =>
    completeTaskRoute.url({
        household: props.householdId,
        task: props.taskId,
    }),
);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        completedAt.value = props.defaultDate ?? localTodayIso();
        notes.value = '';
        error.value = null;
    },
);

function close(): void {
    if (processing.value) {
        return;
    }

    emit('update:open', false);
}

async function submit(): Promise<void> {
    processing.value = true;
    error.value = null;

    const result = await performTaskAction(completeUrl.value, 'post', {
        occurrence_id: props.occurrenceId,
        completed_at: completedAt.value || null,
        notes: notes.value.trim() || null,
    });

    processing.value = false;

    if (!result.ok) {
        error.value =
            result.errors.form ??
            result.errors.occurrence ??
            Object.values(result.errors)[0] ??
            t('tasks.errors.generic');

        return;
    }

    toast.success(t('tasks.modals.complete.success'));
    emit('update:open', false);
    emit('completed');
    router.reload();
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    t('tasks.modals.complete.title')
                }}</DialogTitle>
                <DialogDescription>
                    <template v-if="taskTitle">
                        {{
                            t('tasks.modals.complete.description', {
                                title: taskTitle,
                            })
                        }}
                    </template>
                    <template v-else>
                        {{ t('tasks.modals.complete.descriptionGeneric') }}
                    </template>
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="task-complete-date">
                        {{ t('tasks.modals.complete.date') }}
                    </Label>
                    <Input
                        id="task-complete-date"
                        v-model="completedAt"
                        type="date"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="task-complete-notes">
                        {{ t('tasks.modals.complete.notes') }}
                    </Label>
                    <Textarea
                        id="task-complete-notes"
                        v-model="notes"
                        rows="3"
                        maxlength="5000"
                        :placeholder="
                            t('tasks.modals.complete.notesPlaceholder')
                        "
                    />
                </div>
                <p
                    v-if="error"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ error }}
                </p>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="close"
                >
                    {{ t('tasks.common.cancel') }}
                </Button>
                <Button type="button" :disabled="processing" @click="submit">
                    {{
                        processing
                            ? t('tasks.common.saving')
                            : t('tasks.modals.complete.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
