<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ClipboardCheck,
    Pencil,
    Plus,
    Trash2,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CompleteMaintenanceModal from '@/components/inventory/CompleteMaintenanceModal.vue';
import MaintenanceTaskModal from '@/components/inventory/MaintenanceTaskModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDate, formatMoney, inventoryItemUrl } from '@/lib/inventory';
import type {
    InventoryEconomicTransaction,
    InventoryMaintenanceLog,
    InventoryMaintenanceTask,
    InventoryMember,
} from '@/types';

const props = withDefaults(
    defineProps<{
        householdId: string;
        itemId: string;
        tasks: InventoryMaintenanceTask[];
        logs?: InventoryMaintenanceLog[];
        members?: InventoryMember[];
        transactions?: InventoryEconomicTransaction[];
        currency?: string;
        canManage?: boolean;
        canComplete?: boolean;
    }>(),
    {
        logs: () => [],
        members: () => [],
        transactions: () => [],
        currency: 'EUR',
        canManage: true,
        canComplete: true,
    },
);

const emit = defineEmits<{
    saved: [];
}>();

const { t, locale } = useI18n();

const taskModalOpen = ref(false);
const editingTask = ref<InventoryMaintenanceTask | null>(null);
const completeModalOpen = ref(false);
const completingTask = ref<InventoryMaintenanceTask | null>(null);
const pendingDeleteTask = ref<InventoryMaintenanceTask | null>(null);
const pendingDeleteLog = ref<InventoryMaintenanceLog | null>(null);
const deleting = ref(false);

const activeTasks = computed(
    () => props.tasks.filter((task) => task.is_active).length,
);

function openCreate(): void {
    editingTask.value = null;
    taskModalOpen.value = true;
}

function openEdit(task: InventoryMaintenanceTask): void {
    editingTask.value = task;
    taskModalOpen.value = true;
}

function openComplete(task: InventoryMaintenanceTask): void {
    completingTask.value = task;
    completeModalOpen.value = true;
}

function frequencyLabel(task: InventoryMaintenanceTask): string {
    if (
        task.frequency === 'custom' &&
        task.interval_value !== null &&
        task.interval_unit !== null
    ) {
        return t('inventory.maintenanceSection.customFrequency', {
            value: task.interval_value,
            unit: t(`inventory.intervalUnits.${task.interval_unit}`),
        });
    }

    return task.frequency_label;
}

function responsibleLabel(task: InventoryMaintenanceTask): string {
    return (
        task.responsible_member?.name ??
        t('inventory.maintenanceSection.sharedResponsible')
    );
}

function confirmDeleteTask(): void {
    if (!pendingDeleteTask.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `maintenance-tasks/${pendingDeleteTask.value.id}`,
        ),
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
            onFinish: () => {
                deleting.value = false;
                pendingDeleteTask.value = null;
            },
        },
    );
}

function confirmDeleteLog(): void {
    if (!pendingDeleteLog.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        inventoryItemUrl(
            props.householdId,
            props.itemId,
            `maintenance-logs/${pendingDeleteLog.value.id}`,
        ),
        {
            preserveScroll: true,
            onSuccess: () => emit('saved'),
            onFinish: () => {
                deleting.value = false;
                pendingDeleteLog.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="font-label text-label-md text-foreground">
                        {{ t('inventory.maintenanceSection.tasksTitle') }}
                    </p>
                    <p class="font-caption text-caption text-muted-foreground">
                        {{
                            t('inventory.maintenanceSection.tasksCount', {
                                active: activeTasks,
                                total: tasks.length,
                            })
                        }}
                    </p>
                </div>
                <Button
                    v-if="canManage"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="openCreate"
                >
                    <Plus aria-hidden="true" />
                    {{ t('inventory.maintenanceSection.addTask') }}
                </Button>
            </div>

            <p
                v-if="tasks.length === 0"
                class="rounded-md border border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
            >
                {{ t('inventory.maintenanceSection.emptyTasks') }}
            </p>

            <ul v-else class="grid gap-2">
                <li
                    v-for="task in tasks"
                    :key="task.id"
                    class="flex flex-col gap-2 rounded-md border border-border p-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                        >
                            <Wrench class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ task.name }}
                                </p>
                                <Badge
                                    v-if="task.is_overdue"
                                    variant="destructive"
                                >
                                    {{
                                        t(
                                            'inventory.maintenanceSection.overdue',
                                        )
                                    }}
                                </Badge>
                                <Badge
                                    v-else-if="!task.is_active"
                                    variant="outline"
                                >
                                    {{
                                        t(
                                            'inventory.maintenanceSection.inactive',
                                        )
                                    }}
                                </Badge>
                            </div>
                            <p
                                class="mt-0.5 font-caption text-caption text-muted-foreground"
                            >
                                {{ frequencyLabel(task) }}
                                <template v-if="task.next_due_at">
                                    ·
                                    {{
                                        t(
                                            'inventory.maintenanceSection.nextDue',
                                            {
                                                date: formatDate(
                                                    task.next_due_at,
                                                    locale,
                                                ),
                                            },
                                        )
                                    }}
                                </template>
                                · {{ responsibleLabel(task) }}
                            </p>
                            <p
                                v-if="task.notes"
                                class="mt-1 font-body text-body-sm text-muted-foreground"
                            >
                                {{ task.notes }}
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            v-if="canComplete && task.is_active"
                            type="button"
                            variant="outline"
                            size="xs"
                            @click="openComplete(task)"
                        >
                            <CheckCircle2 aria-hidden="true" />
                            {{ t('inventory.maintenanceSection.complete') }}
                        </Button>
                        <Button
                            v-if="canManage"
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="
                                t('inventory.maintenanceSection.editTask')
                            "
                            @click="openEdit(task)"
                        >
                            <Pencil aria-hidden="true" />
                        </Button>
                        <Button
                            v-if="canManage"
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="
                                t('inventory.maintenanceSection.deleteTask')
                            "
                            @click="pendingDeleteTask = task"
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                </li>
            </ul>
        </div>

        <div v-if="logs.length > 0" class="flex flex-col gap-2">
            <p class="font-label text-label-md text-foreground">
                {{ t('inventory.maintenanceSection.logsTitle') }}
            </p>
            <ul class="grid gap-2">
                <li
                    v-for="log in logs"
                    :key="log.id"
                    class="flex items-start gap-3 rounded-md border border-border p-3"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground"
                    >
                        <ClipboardCheck class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-label text-label-md text-foreground">
                            {{ log.task?.name ?? log.notes ?? '' }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ formatDate(log.completed_at, locale) }}
                            <template v-if="log.completed_by_user">
                                ·
                                {{
                                    t('inventory.maintenanceSection.logBy', {
                                        name: log.completed_by_user.name ?? '',
                                    })
                                }}
                            </template>
                            <template v-if="log.cost_minor !== null">
                                ·
                                {{
                                    formatMoney(
                                        log.cost_minor,
                                        log.currency,
                                        locale,
                                    )
                                }}
                            </template>
                        </p>
                        <p
                            v-if="log.notes"
                            class="mt-1 font-body text-body-sm text-muted-foreground"
                        >
                            {{ log.notes }}
                        </p>
                    </div>
                    <Button
                        v-if="canManage"
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="
                            t('inventory.maintenanceSection.deleteLog')
                        "
                        @click="pendingDeleteLog = log"
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </li>
            </ul>
        </div>

        <MaintenanceTaskModal
            v-if="canManage"
            v-model:open="taskModalOpen"
            :household-id="householdId"
            :item-id="itemId"
            :task="editingTask"
            :members="members"
            @saved="emit('saved')"
        />

        <CompleteMaintenanceModal
            v-model:open="completeModalOpen"
            :household-id="householdId"
            :item-id="itemId"
            :task="completingTask"
            :transactions="transactions"
            :currency="currency"
            @completed="emit('saved')"
        />

        <Dialog
            :open="pendingDeleteTask !== null"
            @update:open="(open) => !open && (pendingDeleteTask = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.maintenanceSection.deleteTaskTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            t(
                                'inventory.maintenanceSection.deleteTaskDescription',
                                { name: pendingDeleteTask?.name ?? '' },
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="deleting"
                        @click="pendingDeleteTask = null"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDeleteTask"
                    >
                        {{ t('inventory.maintenanceSection.deleteConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="pendingDeleteLog !== null"
            @update:open="(open) => !open && (pendingDeleteLog = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{ t('inventory.maintenanceSection.deleteLogTitle') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            t(
                                'inventory.maintenanceSection.deleteLogDescription',
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="deleting"
                        @click="pendingDeleteLog = null"
                    >
                        {{ t('common.actions.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleting"
                        @click="confirmDeleteLog"
                    >
                        {{ t('inventory.maintenanceSection.deleteConfirm') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
