<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { ref, watch } from 'vue';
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
import { memberLabel, performTaskAction } from '@/lib/tasks';
import { update as updateRotationRoute } from '@/routes/households/tasks/rotations';
import type { TaskFamilyRotation, TaskMember } from '@/types/tasks';

type RotationDraft = {
    memberIds: string[];
    nextMemberId: string | null;
};

const props = defineProps<{
    open: boolean;
    householdId: string;
    rotations: TaskFamilyRotation[];
    members: TaskMember[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    updated: [];
}>();

const { t } = useI18n();
const drafts = ref<Record<string, RotationDraft>>({});
const processingTaskId = ref<string | null>(null);
const error = ref<string | null>(null);

function buildDrafts(): void {
    const next: Record<string, RotationDraft> = {};

    for (const rotation of props.rotations) {
        const ids = [...rotation.member_ids];
        const nextMember = rotation.next_member_id ?? ids[0] ?? null;

        if (nextMember && !ids.includes(nextMember)) {
            ids.unshift(nextMember);
        }

        next[rotation.id] = {
            memberIds: ids,
            nextMemberId: nextMember,
        };
    }

    drafts.value = next;
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            buildDrafts();
            error.value = null;
        }
    },
    { immediate: true },
);

watch(
    () => props.rotations,
    () => {
        if (props.open) {
            buildDrafts();
        }
    },
    { deep: true },
);

function draftFor(rotation: TaskFamilyRotation): RotationDraft {
    if (!drafts.value[rotation.id]) {
        drafts.value[rotation.id] = {
            memberIds: [...rotation.member_ids],
            nextMemberId: rotation.next_member_id ?? null,
        };
    }

    return drafts.value[rotation.id];
}

function orderedIds(rotation: TaskFamilyRotation): string[] {
    return draftFor(rotation).memberIds;
}

function move(
    rotation: TaskFamilyRotation,
    index: number,
    direction: -1 | 1,
): void {
    const draft = draftFor(rotation);
    const target = index + direction;

    if (target < 0 || target >= draft.memberIds.length) {
        return;
    }

    const ids = [...draft.memberIds];
    const [item] = ids.splice(index, 1);

    if (item) {
        ids.splice(target, 0, item);
    }

    draft.memberIds = ids;
}

function setNext(rotation: TaskFamilyRotation, value: unknown): void {
    const draft = draftFor(rotation);
    draft.nextMemberId =
        typeof value === 'string' && value !== '' ? value : null;
}

async function save(rotation: TaskFamilyRotation): Promise<void> {
    const draft = draftFor(rotation);

    if (draft.memberIds.length === 0) {
        error.value = t('tasks.modals.rotations.membersRequired');

        return;
    }

    processingTaskId.value = rotation.task_id;
    error.value = null;

    const result = await performTaskAction(
        updateRotationRoute.url({
            household: props.householdId,
            task: rotation.task_id,
        }),
        'put',
        {
            member_ids: draft.memberIds,
            next_member_id: draft.nextMemberId,
        },
    );

    processingTaskId.value = null;

    if (!result.ok) {
        error.value =
            result.errors.form ??
            result.errors.member_ids ??
            Object.values(result.errors)[0] ??
            t('tasks.errors.generic');

        return;
    }

    toast.success(t('tasks.modals.rotations.success'));
    emit('update:open', false);
    emit('updated');
    router.reload();
}

function close(): void {
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{
                    t('tasks.modals.rotations.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ t('tasks.modals.rotations.description') }}
                </DialogDescription>
            </DialogHeader>

            <p
                v-if="rotations.length === 0"
                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.modals.rotations.empty') }}
            </p>

            <div v-else class="grid gap-4">
                <section
                    v-for="rotation in rotations"
                    :key="rotation.id"
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                >
                    <div>
                        <h3 class="font-label text-label-md text-foreground">
                            {{ rotation.title }}
                        </h3>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.modals.rotations.orderHint') }}
                        </p>
                    </div>

                    <ol class="grid gap-2">
                        <li
                            v-for="(memberId, index) in orderedIds(rotation)"
                            :key="`${rotation.id}-${memberId}`"
                            class="flex items-center justify-between gap-2 rounded-md border border-border bg-background px-3 py-2"
                        >
                            <span
                                class="font-body text-body-sm text-foreground"
                            >
                                {{ index + 1 }}.
                                {{ memberLabel(t, memberId, members) }}
                            </span>
                            <div class="flex items-center gap-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :disabled="index === 0"
                                    :aria-label="
                                        t('tasks.modals.rotations.moveUp')
                                    "
                                    @click="move(rotation, index, -1)"
                                >
                                    <ArrowUp aria-hidden="true" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    :disabled="
                                        index ===
                                        orderedIds(rotation).length - 1
                                    "
                                    :aria-label="
                                        t('tasks.modals.rotations.moveDown')
                                    "
                                    @click="move(rotation, index, 1)"
                                >
                                    <ArrowDown aria-hidden="true" />
                                </Button>
                            </div>
                        </li>
                    </ol>

                    <div class="grid gap-1.5">
                        <Label :for="`rotation-next-${rotation.id}`">
                            {{ t('tasks.modals.rotations.nextMember') }}
                        </Label>
                        <Select
                            :model-value="
                                draftFor(rotation).nextMemberId ?? undefined
                            "
                            @update:model-value="
                                (value) => setNext(rotation, value)
                            "
                        >
                            <SelectTrigger :id="`rotation-next-${rotation.id}`">
                                <SelectValue
                                    :placeholder="
                                        t('tasks.modals.rotations.nextMember')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="memberId in orderedIds(rotation)"
                                    :key="`next-${rotation.id}-${memberId}`"
                                    :value="memberId"
                                >
                                    {{ memberLabel(t, memberId, members) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="flex justify-end">
                        <Button
                            type="button"
                            size="sm"
                            :disabled="processingTaskId === rotation.task_id"
                            @click="save(rotation)"
                        >
                            {{
                                processingTaskId === rotation.task_id
                                    ? t('tasks.common.saving')
                                    : t('tasks.common.save')
                            }}
                        </Button>
                    </div>
                </section>

                <p
                    v-if="error"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ error }}
                </p>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="close">
                    {{ t('tasks.common.close') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
