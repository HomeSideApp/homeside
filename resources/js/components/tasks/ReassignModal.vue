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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { memberName, performTaskAction } from '@/lib/tasks';
import { reassign as reassignRoute } from '@/routes/households/tasks';
import type { TaskMember } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        open: boolean;
        householdId: string;
        taskId: string;
        taskTitle?: string | null;
        members: TaskMember[];
        currentMemberId?: string | null;
    }>(),
    {
        taskTitle: null,
        currentMemberId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    reassigned: [];
}>();

const { t } = useI18n();
const selectedMemberId = ref('');
const processing = ref(false);
const error = ref<string | null>(null);

const reassignUrl = computed(() =>
    reassignRoute.url({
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

        selectedMemberId.value =
            props.currentMemberId ?? props.members[0]?.id ?? '';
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
    if (!selectedMemberId.value) {
        error.value = t('tasks.modals.reassign.memberRequired');

        return;
    }

    processing.value = true;
    error.value = null;

    const result = await performTaskAction(reassignUrl.value, 'post', {
        assigned_member_id: selectedMemberId.value,
    });

    processing.value = false;

    if (!result.ok) {
        error.value =
            result.errors.form ??
            result.errors.assigned_member_id ??
            Object.values(result.errors)[0] ??
            t('tasks.errors.generic');

        return;
    }

    toast.success(t('tasks.modals.reassign.success'));
    emit('update:open', false);
    emit('reassigned');
    router.reload();
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    t('tasks.modals.reassign.title')
                }}</DialogTitle>
                <DialogDescription v-if="taskTitle">
                    {{ taskTitle }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label>{{ t('tasks.modals.reassign.member') }}</Label>
                    <Select v-model="selectedMemberId">
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="
                                    t('tasks.modals.reassign.memberPlaceholder')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="member in members"
                                :key="member.id"
                                :value="member.id"
                            >
                                {{ memberName(member) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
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
                            : t('tasks.modals.reassign.submit')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
