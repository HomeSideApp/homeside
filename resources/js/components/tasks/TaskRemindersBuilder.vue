<script setup lang="ts">
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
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
import {
    combineDateAndTime,
    dateFromDateTime,
    formatTaskDateTime,
    memberName,
    reminderOffsetLabel,
    taskReminderOffsets,
    timeFromDateTime,
} from '@/lib/tasks';
import type { TaskMember, TaskReminderDraft } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        modelValue: TaskReminderDraft[];
        members: TaskMember[];
        errors?: Record<string, string | undefined>;
    }>(),
    {
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: TaskReminderDraft[]];
}>();

const { t, locale } = useI18n();
const dialogOpen = ref(false);
const editingIndex = ref<number | null>(null);
const localError = ref<string | null>(null);
const mode = ref<'relative' | 'exact'>('relative');
const offset = ref('60');
const exactDate = ref('');
const exactTime = ref('09:00');
const recipients = ref<string[]>([]);

const offsetOptions = computed(() =>
    taskReminderOffsets().map((minutes) => ({
        value: String(minutes),
        label: reminderOffsetLabel(t, minutes),
    })),
);

const dialogTitle = computed(() =>
    editingIndex.value === null
        ? t('tasks.form.reminders.editorTitle')
        : t('tasks.form.reminders.editorEditTitle'),
);

function openAdd(): void {
    editingIndex.value = null;
    mode.value = 'relative';
    offset.value = '60';
    exactDate.value = '';
    exactTime.value = '09:00';
    recipients.value = [];
    localError.value = null;
    dialogOpen.value = true;
}

function openEdit(index: number): void {
    const rule = props.modelValue[index];

    if (!rule) {
        return;
    }

    editingIndex.value = index;
    mode.value = rule.remind_at ? 'exact' : 'relative';
    offset.value = rule.offset_minutes ? String(rule.offset_minutes) : '60';
    exactDate.value = dateFromDateTime(rule.remind_at);
    exactTime.value = timeFromDateTime(rule.remind_at) || '09:00';
    recipients.value = [...rule.recipient_member_ids];
    localError.value = null;
    dialogOpen.value = true;
}

function toggleRecipient(memberId: string): void {
    recipients.value = recipients.value.includes(memberId)
        ? recipients.value.filter((id) => id !== memberId)
        : [...recipients.value, memberId];
}

function saveRule(): void {
    if (mode.value === 'exact' && !exactDate.value) {
        localError.value = t('tasks.form.reminders.exactDate');

        return;
    }

    const remindAt =
        mode.value === 'exact'
            ? combineDateAndTime(exactDate.value, exactTime.value)
            : null;
    const rule: TaskReminderDraft = {
        id:
            editingIndex.value !== null
                ? (props.modelValue[editingIndex.value]?.id ?? null)
                : null,
        offset_minutes: mode.value === 'relative' ? Number(offset.value) : null,
        remind_at: remindAt ?? '',
        recipient_member_ids: [...recipients.value],
    };

    if (editingIndex.value === null) {
        emit('update:modelValue', [...props.modelValue, rule]);
    } else {
        emit(
            'update:modelValue',
            props.modelValue.map((current, index) =>
                index === editingIndex.value ? rule : current,
            ),
        );
    }

    dialogOpen.value = false;
}

function removeRule(index: number): void {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, current) => current !== index),
    );
}

function recipientNames(rule: TaskReminderDraft): string {
    if (rule.recipient_member_ids.length === 0) {
        return t('tasks.form.reminders.noRecipients');
    }

    return rule.recipient_member_ids
        .map((memberId) =>
            memberName(props.members.find((member) => member.id === memberId)),
        )
        .filter(Boolean)
        .join(', ');
}

function ruleSummary(rule: TaskReminderDraft): string {
    const names = recipientNames(rule);

    if (rule.remind_at) {
        return t('tasks.form.reminders.summaryExact', {
            date: formatTaskDateTime(rule.remind_at, locale.value),
            recipients: names,
        });
    }

    return t('tasks.form.reminders.summaryRelative', {
        offset: reminderOffsetLabel(t, Number(rule.offset_minutes ?? 60)),
        recipients: names,
    });
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('tasks.form.reminders.rulesTitle') }}
            </p>
            <Button type="button" variant="outline" size="sm" @click="openAdd">
                <Plus aria-hidden="true" />
                {{ t('tasks.form.reminders.addRule') }}
            </Button>
        </div>

        <p
            v-if="modelValue.length === 0"
            class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('tasks.form.reminders.empty') }}
        </p>

        <div v-else class="flex flex-col gap-2">
            <div
                v-for="(rule, index) in modelValue"
                :key="rule.id ?? `reminder-${index}`"
                class="flex items-center justify-between gap-3 rounded-md border border-border bg-background px-3 py-2"
            >
                <p
                    class="min-w-0 flex-1 font-body text-body-sm text-foreground"
                >
                    • {{ ruleSummary(rule) }}
                </p>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.reminders.edit')"
                        @click="openEdit(index)"
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('tasks.form.reminders.remove')"
                        @click="removeRule(index)"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </div>

        <p
            v-if="errors.reminder_rules"
            class="font-body text-body-sm text-destructive"
            role="alert"
        >
            {{ errors.reminder_rules }}
        </p>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ dialogTitle }}</DialogTitle>
                    <DialogDescription>
                        {{ t('tasks.form.blocks.rem.description') }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-4">
                    <fieldset class="grid gap-2">
                        <legend
                            class="font-label text-label-md text-foreground"
                        >
                            {{ t('tasks.form.reminders.whenLabel') }}
                        </legend>
                        <label
                            class="flex cursor-pointer items-center gap-2 rounded-md border border-border p-3 font-body text-body-sm"
                            :class="
                                mode === 'relative'
                                    ? 'border-primary bg-secondary/40'
                                    : ''
                            "
                        >
                            <input
                                v-model="mode"
                                type="radio"
                                value="relative"
                                class="accent-primary"
                            />
                            <span>{{
                                t('tasks.form.reminders.offsets.day1')
                            }}</span>
                        </label>
                        <label
                            class="flex cursor-pointer items-center gap-2 rounded-md border border-border p-3 font-body text-body-sm"
                            :class="
                                mode === 'exact'
                                    ? 'border-primary bg-secondary/40'
                                    : ''
                            "
                        >
                            <input
                                v-model="mode"
                                type="radio"
                                value="exact"
                                class="accent-primary"
                            />
                            <span>{{
                                t('tasks.form.reminders.offsets.custom')
                            }}</span>
                        </label>
                    </fieldset>

                    <div v-if="mode === 'relative'" class="grid gap-1.5">
                        <Label for="reminder-offset">
                            {{ t('tasks.form.reminders.whenLabel') }}
                        </Label>
                        <Select v-model="offset">
                            <SelectTrigger id="reminder-offset">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in offsetOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-else class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="reminder-exact-date">
                                {{ t('tasks.form.reminders.exactDate') }}
                            </Label>
                            <DatePicker
                                id="reminder-exact-date"
                                v-model="exactDate"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="reminder-exact-time">
                                {{ t('tasks.form.reminders.exactTime') }}
                            </Label>
                            <Input
                                id="reminder-exact-time"
                                v-model="exactTime"
                                type="time"
                            />
                        </div>
                    </div>

                    <fieldset class="grid gap-2">
                        <legend
                            class="font-label text-label-md text-foreground"
                        >
                            {{ t('tasks.form.reminders.recipientsLabel') }}
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="member in members"
                                :key="member.id"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 font-body text-body-sm"
                                :class="
                                    recipients.includes(member.id)
                                        ? 'border-primary bg-secondary/50'
                                        : ''
                                "
                            >
                                <input
                                    type="checkbox"
                                    class="accent-primary"
                                    :checked="recipients.includes(member.id)"
                                    @change="toggleRecipient(member.id)"
                                />
                                <span>{{ memberName(member) }}</span>
                            </label>
                        </div>
                    </fieldset>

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
                        @click="dialogOpen = false"
                    >
                        {{ t('tasks.form.reminders.cancel') }}
                    </Button>
                    <Button type="button" @click="saveRule">
                        {{ t('tasks.form.reminders.saveRule') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
