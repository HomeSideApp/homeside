<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ManageRotationsModal from '@/components/tasks/ManageRotationsModal.vue';
import ReassignModal from '@/components/tasks/ReassignModal.vue';
import TaskEmptyState from '@/components/tasks/TaskEmptyState.vue';
import TasksShell from '@/components/tasks/TasksShell.vue';
import { Button } from '@/components/ui/button';
import {
    formatMinutes,
    formatRelativeDate,
    formatTaskTime,
    localTodayIso,
    memberInitials,
} from '@/lib/tasks';
import { create as tasksCreate } from '@/routes/households/tasks';
import { index as familyIndex } from '@/routes/households/tasks/family';
import type {
    TaskBreadcrumb,
    TaskFamilyMemberCard,
    TaskFamilyPeriod,
    TaskFamilyRotation,
    TaskMember,
    TasksCan,
    TasksHousehold,
    TasksPermissions,
} from '@/types/tasks';

const props = defineProps<{
    household: TasksHousehold;
    enabled_modules: string[];
    breadcrumbs: TaskBreadcrumb[];
    permissions: TasksPermissions;
    can: TasksCan;
    period: TaskFamilyPeriod;
    members: TaskFamilyMemberCard[];
    rotations: TaskFamilyRotation[];
    member_options: TaskMember[];
}>();

const { t, locale } = useI18n();
const manageOpen = ref(false);
const reassignOpen = ref(false);
const reassignTarget = ref<TaskFamilyRotation | null>(null);
const today = computed(() => localTodayIso());

const newTaskHref = computed(() =>
    tasksCreate.url(props.household.id, { query: { kind: 'task' } }),
);

const avatarClasses = [
    'bg-primary text-primary-foreground',
    'bg-secondary text-secondary-foreground',
    'bg-accent text-accent-foreground',
    'bg-muted text-foreground',
];

function setPeriod(period: 'week' | 'month'): void {
    if (props.period.type === period) {
        return;
    }

    router.get(
        familyIndex.url(props.household.id),
        period === 'month' ? { period: 'month' } : {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function nextTaskLabel(member: TaskFamilyMemberCard): string {
    if (!member.next_task) {
        return t('tasks.family.noNextTask');
    }

    const next = member.next_task;
    const relative = formatRelativeDate(
        t,
        next.due_date,
        today.value,
        locale.value,
    );
    const time = formatTaskTime(next.due_time);
    const when = time ? `${relative} ${time}` : relative;

    return `${next.title} (${when})`;
}

function turnLabel(turn: TaskFamilyRotation['turns'][number]): string {
    if (turn.slot === 'today') {
        return t('tasks.family.turns.today', {
            name: turn.member_name ?? t('tasks.members.unnamed'),
        });
    }

    if (turn.slot === 'tomorrow') {
        return t('tasks.family.turns.tomorrow', {
            name: turn.member_name ?? t('tasks.members.unnamed'),
        });
    }

    let weekday = turn.date;

    try {
        const label = new Intl.DateTimeFormat(locale.value, {
            weekday: 'long',
        }).format(new Date(`${turn.date}T00:00:00`));
        weekday = label.charAt(0).toUpperCase() + label.slice(1);
    } catch {
        weekday = turn.date;
    }

    return t('tasks.family.turns.weekday', {
        weekday,
        name: turn.member_name ?? t('tasks.members.unnamed'),
    });
}

function rotationTurns(rotation: TaskFamilyRotation): string {
    return rotation.turns.map(turnLabel).join(' · ');
}

function openReassign(rotation: TaskFamilyRotation): void {
    reassignTarget.value = rotation;
    reassignOpen.value = true;
}

const reassignTitle = computed(() => reassignTarget.value?.title ?? '');
</script>

<template>
    <Head :title="t('tasks.tabs.family')" />

    <TasksShell
        :household="household"
        :can="can"
        :breadcrumbs="breadcrumbs"
        active-tab="family"
    >
        <template #actions>
            <template v-if="can.write">
                <Button
                    type="button"
                    variant="secondary"
                    @click="manageOpen = true"
                >
                    <RefreshCw aria-hidden="true" />
                    {{ t('tasks.header.manageRotations') }}
                </Button>
                <Button as-child>
                    <Link :href="newTaskHref">
                        <Plus aria-hidden="true" />
                        {{ t('tasks.header.newTask') }}
                    </Link>
                </Button>
            </template>
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="font-caption text-caption text-muted-foreground">
                {{
                    t('tasks.family.periodRange', {
                        start: period.start,
                        end: period.end,
                    })
                }}
            </p>
            <div
                class="inline-flex rounded-md border border-border bg-card p-0.5"
                role="group"
                :aria-label="t('tasks.family.periodLabel')"
            >
                <button
                    type="button"
                    class="h-8 rounded px-3 font-caption text-caption transition-colors"
                    :class="
                        period.type === 'week'
                            ? 'bg-secondary text-primary'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="period.type === 'week'"
                    @click="setPeriod('week')"
                >
                    {{ t('tasks.family.periodWeek') }}
                </button>
                <button
                    type="button"
                    class="h-8 rounded px-3 font-caption text-caption transition-colors"
                    :class="
                        period.type === 'month'
                            ? 'bg-secondary text-primary'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="period.type === 'month'"
                    @click="setPeriod('month')"
                >
                    {{ t('tasks.family.periodMonth') }}
                </button>
            </div>
        </div>

        <TaskEmptyState
            v-if="members.length === 0"
            :title="t('tasks.family.emptyMembers.title')"
            :description="t('tasks.family.emptyMembers.description')"
        />

        <section v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <article
                v-for="(member, index) in members"
                :key="member.member_id"
                class="flex flex-col justify-between gap-4 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-full font-headline text-title-md"
                        :class="avatarClasses[index % avatarClasses.length]"
                    >
                        {{ memberInitials(member.name) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ member.name ?? t('tasks.members.unnamed') }}
                        </h2>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{
                                t('tasks.family.estimatedTime', {
                                    time: formatMinutes(
                                        t,
                                        member.estimated_minutes,
                                    ),
                                })
                            }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 font-caption text-caption">
                    <div class="rounded border border-border bg-background p-2">
                        <span class="text-muted-foreground">
                            {{ t('tasks.family.pending') }}
                        </span>
                        <p
                            class="font-label text-label-md text-foreground tabular-nums"
                        >
                            {{ member.pending }}
                        </p>
                    </div>
                    <div class="rounded border border-border bg-background p-2">
                        <span class="text-muted-foreground">
                            {{ t('tasks.family.completed') }}
                        </span>
                        <p
                            class="font-label text-label-md text-primary tabular-nums"
                        >
                            {{ member.completed }}
                        </p>
                    </div>
                </div>

                <p class="font-caption text-caption text-muted-foreground">
                    {{ t('tasks.family.next') }}:
                    {{ nextTaskLabel(member) }}
                </p>
            </article>
        </section>

        <section
            class="flex flex-col gap-3 rounded-lg border border-border bg-card p-5"
        >
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('tasks.family.rotationsTitle') }}
                </h2>
                <button
                    v-if="can.write"
                    type="button"
                    class="font-caption text-caption text-primary hover:underline"
                    @click="manageOpen = true"
                >
                    {{ t('tasks.family.editTurns') }} →
                </button>
            </div>

            <p
                v-if="rotations.length === 0"
                class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('tasks.family.rotationsEmpty') }}
            </p>

            <div v-else class="grid gap-3 md:grid-cols-2">
                <div
                    v-for="rotation in rotations"
                    :key="rotation.id"
                    class="flex items-center justify-between gap-3 rounded-md border border-border bg-background p-3.5"
                >
                    <div class="min-w-0">
                        <p class="font-label text-label-md text-foreground">
                            {{ rotation.title }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ rotationTurns(rotation) }}
                        </p>
                    </div>
                    <Button
                        v-if="can.write"
                        type="button"
                        variant="secondary"
                        size="sm"
                        class="shrink-0"
                        @click="openReassign(rotation)"
                    >
                        {{ t('tasks.family.reassign') }}
                    </Button>
                </div>
            </div>
        </section>

        <ManageRotationsModal
            v-model:open="manageOpen"
            :household-id="household.id"
            :rotations="rotations"
            :members="member_options"
        />

        <ReassignModal
            v-if="reassignTarget"
            v-model:open="reassignOpen"
            :household-id="household.id"
            :task-id="reassignTarget.task_id"
            :task-title="reassignTitle"
            :members="member_options"
            :current-member-id="reassignTarget.next_member_id ?? null"
        />
    </TasksShell>
</template>
