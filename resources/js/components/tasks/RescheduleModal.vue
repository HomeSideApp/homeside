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
import { localTodayIso, performTaskAction } from '@/lib/tasks';
import { reschedule as rescheduleRoute } from '@/routes/households/tasks';
import type { TaskRescheduleScope } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        taskId: string;
        occurrenceId?: string | null;
        taskTitle?: string | null;
        initialDate?: string | null;
        initialTime?: string | null;
        initialScope?: TaskRescheduleScope;
    }>(),
    {
        occurrenceId: null,
        taskTitle: null,
        initialDate: null,
        initialTime: null,
        initialScope: 'single',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    rescheduled: [];
}>();

const { t } = useI18n();
const dueDate = ref(localTodayIso());
const dueTime = ref('');
const scope = ref<TaskRescheduleScope>('single');
const processing = ref(false);
const error = ref<string | null>(null);

const rescheduleUrl = computed(() =>
    rescheduleRoute.url({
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

        dueDate.value = props.initialDate ?? localTodayIso();
        dueTime.value = props.initialTime ? props.initialTime.slice(0, 5) : '';
        scope.value = props.initialScope;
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
    if (!dueDate.value) {
        error.value = t('tasks.modals.reschedule.dateRequired');

        return;
    }

    processing.value = true;
    error.value = null;

    const result = await performTaskAction(rescheduleUrl.value, 'post', {
        occurrence_id: props.occurrenceId,
        due_date: dueDate.value,
        due_time: dueTime.value || null,
        scope: scope.value,
    });

    processing.value = false;

    if (!result.ok) {
        error.value =
            result.errors.form ??
            result.errors.due_date ??
            Object.values(result.errors)[0] ??
            t('tasks.errors.generic');

        return;
    }

    toast.success(t('tasks.modals.reschedule.success'));
    emit('update:open', false);
    emit('rescheduled');
    router.reload();
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{ t('tasks.modals.reschedule.title') }}
                </DialogTitle>
                <DialogDescription v-if="taskTitle">
                    {{ taskTitle }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="task-reschedule-date">
                            {{ t('tasks.modals.reschedule.date') }}
                        </Label>
                        <Input
                            id="task-reschedule-date"
                            v-model="dueDate"
                            type="date"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="task-reschedule-time">
                            {{ t('tasks.modals.reschedule.time') }}
                        </Label>
                        <Input
                            id="task-reschedule-time"
                            v-model="dueTime"
                            type="time"
                        />
                    </div>
                </div>

                <fieldset class="grid gap-2">
                    <legend class="font-label text-label-md text-foreground">
                        {{ t('tasks.modals.reschedule.scopeLabel') }}
                    </legend>
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-md border border-border p-3 font-body text-body-sm"
                        :class="
                            scope === 'single'
                                ? 'border-primary bg-secondary/40'
                                : ''
                        "
                    >
                        <input
                            v-model="scope"
                            type="radio"
                            value="single"
                            class="accent-primary"
                        />
                        <span>{{
                            t('tasks.modals.reschedule.scopeSingle')
                        }}</span>
                    </label>
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-md border border-border p-3 font-body text-body-sm"
                        :class="
                            scope === 'future'
                                ? 'border-primary bg-secondary/40'
                                : ''
                        "
                    >
                        <input
                            v-model="scope"
                            type="radio"
                            value="future"
                            class="accent-primary"
                        />
                        <span>{{
                            t('tasks.modals.reschedule.scopeFuture')
                        }}</span>
                    </label>
                </fieldset>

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
                            : t('tasks.modals.reschedule.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
