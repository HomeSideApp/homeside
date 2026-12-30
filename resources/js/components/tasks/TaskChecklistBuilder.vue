<script setup lang="ts">
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    formatMinutes,
    memberLabel,
    numberInputValue,
    parseOptionalNumber,
} from '@/lib/tasks';
import type {
    TaskChecklistStepDraft,
    TaskExecutionMode,
    TaskMember,
} from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        steps: TaskChecklistStepDraft[];
        executionMode: TaskExecutionMode;
        members: TaskMember[];
        errors?: Record<string, string | undefined>;
    }>(),
    {
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    'update:steps': [value: TaskChecklistStepDraft[]];
    'update:executionMode': [value: TaskExecutionMode];
}>();

const { t } = useI18n();
const modalOpen = ref(false);
const editingIndex = ref<number | null>(null);
const localError = ref<string | null>(null);
const draft = ref<TaskChecklistStepDraft>(emptyDraft());

function emptyDraft(): TaskChecklistStepDraft {
    return {
        title: '',
        instructions: '',
        assigned_member_id: '',
        estimated_minutes: '',
        is_required: false,
    };
}

const modalTitle = computed(() =>
    editingIndex.value === null
        ? t('tasks.form.checklist.addStep')
        : t('tasks.form.checklist.editStep'),
);

function openAdd(): void {
    editingIndex.value = null;
    draft.value = emptyDraft();
    localError.value = null;
    modalOpen.value = true;
}

function openEdit(index: number): void {
    editingIndex.value = index;
    draft.value = {
        ...props.steps[index],
        instructions: props.steps[index]?.instructions ?? '',
        assigned_member_id: props.steps[index]?.assigned_member_id ?? '',
        estimated_minutes: props.steps[index]?.estimated_minutes ?? '',
        is_required: Boolean(props.steps[index]?.is_required),
    };
    localError.value = null;
    modalOpen.value = true;
}

function saveStep(): void {
    const title = draft.value.title.trim();

    if (title === '') {
        localError.value = t('tasks.form.errorFields.title');

        return;
    }

    const step: TaskChecklistStepDraft = {
        ...draft.value,
        title,
        instructions: draft.value.instructions.trim(),
        estimated_minutes: numberInputValue(
            draft.value.estimated_minutes,
        ).trim(),
    };

    if (editingIndex.value === null) {
        emit('update:steps', [...props.steps, step]);
    } else {
        emit(
            'update:steps',
            props.steps.map((current, index) =>
                index === editingIndex.value ? step : current,
            ),
        );
    }

    modalOpen.value = false;
}

function removeStep(index: number): void {
    emit(
        'update:steps',
        props.steps.filter((_, current) => current !== index),
    );
}

function stepMeta(step: TaskChecklistStepDraft): string {
    const parts: string[] = [];

    if (step.assigned_member_id) {
        parts.push(memberLabel(t, step.assigned_member_id, props.members));
    }

    const estimatedMinutes = parseOptionalNumber(step.estimated_minutes);

    if (estimatedMinutes !== null) {
        parts.push(formatMinutes(t, estimatedMinutes));
    }

    return parts.join(' · ');
}

function setExecutionMode(mode: TaskExecutionMode): void {
    emit('update:executionMode', mode);
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('tasks.form.checklist.stepsTitle') }}
            </p>
            <Button type="button" variant="outline" size="sm" @click="openAdd">
                <Plus aria-hidden="true" />
                {{ t('tasks.form.checklist.addStep') }}
            </Button>
        </div>

        <p
            v-if="steps.length === 0"
            class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('tasks.form.checklist.empty') }}
        </p>

        <div v-else class="flex flex-col gap-2">
            <article
                v-for="(step, index) in steps"
                :key="step.id ?? `step-${index}`"
                class="flex flex-col gap-2 rounded-md border border-border bg-background p-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-label text-label-md text-foreground">
                            {{ index + 1 }}. {{ step.title }}
                        </span>
                        <Badge
                            v-if="step.is_required"
                            variant="secondary"
                            class="bg-accent text-accent-foreground"
                        >
                            {{ t('tasks.form.checklist.requiredBadge') }}
                        </Badge>
                    </div>
                    <p
                        v-if="step.instructions"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ step.instructions }}
                    </p>
                    <p
                        v-if="stepMeta(step)"
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ stepMeta(step) }}
                    </p>
                    <p
                        v-if="errors[`checklist_steps.${index}.title`]"
                        class="font-body text-body-sm text-destructive"
                    >
                        {{ errors[`checklist_steps.${index}.title`] }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.checklist.edit')"
                        @click="openEdit(index)"
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.checklist.remove')"
                        @click="removeStep(index)"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
            </article>
        </div>

        <fieldset class="grid gap-2">
            <legend class="font-label text-label-md text-foreground">
                {{ t('tasks.form.checklist.executionMode') }}
            </legend>
            <label
                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background p-3"
                :class="
                    executionMode === 'independent'
                        ? 'border-primary bg-secondary/40'
                        : undefined
                "
            >
                <input
                    type="radio"
                    name="task-execution-mode"
                    value="independent"
                    class="mt-1 accent-primary"
                    :checked="executionMode === 'independent'"
                    @change="setExecutionMode('independent')"
                />
                <span class="flex flex-col">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('tasks.form.checklist.independentTitle') }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.form.checklist.independentDesc') }}
                    </span>
                </span>
            </label>
            <label
                class="flex cursor-pointer items-start gap-3 rounded-md border border-border bg-background p-3"
                :class="
                    executionMode === 'sequential'
                        ? 'border-primary bg-secondary/40'
                        : undefined
                "
            >
                <input
                    type="radio"
                    name="task-execution-mode"
                    value="sequential"
                    class="mt-1 accent-primary"
                    :checked="executionMode === 'sequential'"
                    @change="setExecutionMode('sequential')"
                />
                <span class="flex flex-col">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('tasks.form.checklist.sequentialTitle') }}
                    </span>
                    <span
                        class="font-caption text-caption text-muted-foreground"
                    >
                        {{ t('tasks.form.checklist.sequentialDesc') }}
                    </span>
                </span>
            </label>
        </fieldset>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ modalTitle }}</DialogTitle>
                    <DialogDescription>
                        {{ t('tasks.form.blocks.chk.description') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-3">
                    <div class="grid gap-1.5">
                        <Label for="checklist-step-title">
                            {{ t('tasks.form.checklist.stepTitle') }} *
                        </Label>
                        <Input
                            id="checklist-step-title"
                            v-model="draft.title"
                            maxlength="255"
                            :placeholder="
                                t('tasks.form.checklist.stepTitlePlaceholder')
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="checklist-step-instructions">
                            {{ t('tasks.form.checklist.stepInstructions') }}
                        </Label>
                        <Textarea
                            id="checklist-step-instructions"
                            v-model="draft.instructions"
                            rows="2"
                            maxlength="2000"
                            :placeholder="
                                t(
                                    'tasks.form.checklist.stepInstructionsPlaceholder',
                                )
                            "
                        />
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="checklist-step-assignee">
                                {{ t('tasks.form.checklist.stepAssignee') }}
                            </Label>
                            <Select
                                :model-value="
                                    draft.assigned_member_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (draft.assigned_member_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="checklist-step-assignee">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.form.checklist.stepAssigneeInherit',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="member in members"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ memberLabel(t, member.id, members) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="checklist-step-duration">
                                {{ t('tasks.form.checklist.stepDuration') }}
                            </Label>
                            <Input
                                id="checklist-step-duration"
                                :model-value="
                                    numberInputValue(draft.estimated_minutes)
                                "
                                type="number"
                                min="1"
                                step="1"
                                @update:model-value="
                                    (value) =>
                                        (draft.estimated_minutes =
                                            numberInputValue(value))
                                "
                            />
                        </div>
                    </div>
                    <label
                        class="flex items-center gap-2 font-body text-body-sm"
                    >
                        <Checkbox
                            :model-value="draft.is_required"
                            @update:model-value="
                                (value) => (draft.is_required = value === true)
                            "
                        />
                        <span>{{
                            t('tasks.form.checklist.stepRequired')
                        }}</span>
                    </label>
                    <p
                        v-if="localError"
                        class="font-body text-body-sm text-destructive"
                        role="alert"
                    >
                        {{ localError }}
                    </p>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="modalOpen = false"
                    >
                        {{ t('tasks.common.cancel') }}
                    </Button>
                    <Button type="button" @click="saveStep">
                        {{ t('tasks.form.checklist.saveStep') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
