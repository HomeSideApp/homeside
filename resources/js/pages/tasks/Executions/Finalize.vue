<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, ExternalLink } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import EconomicLinkPicker from '@/components/inventory/EconomicLinkPicker.vue';
import TaskDocumentsField from '@/components/tasks/TaskDocumentsField.vue';
import TaskMeasurementRows from '@/components/tasks/TaskMeasurementRows.vue';
import type { MeasurementRow } from '@/components/tasks/TaskMeasurementRows.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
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
    combineDateAndTime,
    decimalToMinor,
    draftPhotosToTaskFiles,
    executionDraftKey,
    formatTaskDate,
    formatTaskMoney,
    localTodayIso,
    memberName,
    numberInputValue,
    parseOptionalNumber,
    readExecutionDraft,
    taskResultOptions,
} from '@/lib/tasks';
import { finalize as finalizeTask } from '@/routes/households/tasks/executions';
import type {
    InventoryEconomicLinkDraft,
    InventoryEconomicTransaction,
    InventoryLinkableDocument,
} from '@/types';
import type {
    TaskBreadcrumb,
    TaskDocumentRow,
    TaskEconomyLinkFormDraft,
    TaskFormOptions,
    TaskLinkedDocumentDraft,
    TaskMaterial,
    TaskOccurrenceRecord,
    TaskPendingDocument,
    TaskProgress,
    TaskRecord,
    TaskResult,
    TasksCan,
    TasksHousehold,
    TasksPermissions,
} from '@/types/tasks';

interface MaterialConsumptionDraft {
    selected: boolean;
    task_material_id: string | null;
    inventory_item_id: string | null;
    name: string;
    quantity: string;
    unit: string;
    cost_minor: number | null;
    currency: string | null;
    stock: number;
}

interface FinalizeFormModel {
    completed_date: string;
    completed_time: string;
    completed_by_member_id: string;
    real_duration_minutes: string;
    result: TaskResult;
    final_equipment_status: string;
    notes: string;
    measurements: MeasurementRow[];
    materials: MaterialConsumptionDraft[];
    real_cost: string;
    currency: string;
    paid_by_member_id: string;
    economy_link: TaskEconomyLinkFormDraft;
    create_follow_up: boolean;
    follow_up_title: string;
    follow_up_due_date: string;
}

const props = defineProps<{
    household: TasksHousehold;
    enabled_modules: string[];
    breadcrumbs: TaskBreadcrumb[];
    permissions: TasksPermissions;
    can: TasksCan;
    task: TaskRecord;
    occurrence: TaskOccurrenceRecord | null;
    progress: TaskProgress;
    materials: TaskMaterial[];
    next_recurrence_date: string | null;
    options: TaskFormOptions;
}>();

const { t, locale } = useI18n();
const pendingDocuments = ref<TaskPendingDocument[]>([]);
const linkedDocuments = ref<TaskLinkedDocumentDraft[]>([]);
const restoredDraft = ref(false);

const existingDocuments = computed<TaskDocumentRow[]>(
    () => (props.task.documents ?? []) as TaskDocumentRow[],
);
const documentCandidates = computed<InventoryLinkableDocument[]>(
    () => props.options.linkable_documents ?? [],
);
const economicTransactions = computed<InventoryEconomicTransaction[]>(
    () => props.options.economic_transactions ?? [],
);

const resultOptions = computed(() => taskResultOptions(t));

function currentTime(): string {
    const now = new Date();

    return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
}

function defaultDuration(): string {
    if (props.occurrence?.real_duration_minutes) {
        return String(props.occurrence.real_duration_minutes);
    }

    if (!props.occurrence?.started_at) {
        return '';
    }

    const started = new Date(props.occurrence.started_at).getTime();

    if (Number.isNaN(started)) {
        return '';
    }

    return String(Math.max(0, Math.round((Date.now() - started) / 60000)));
}

function defaultMeasurements(): MeasurementRow[] {
    const stored = props.occurrence?.measurements ?? {};

    if (Object.keys(stored).length > 0) {
        return Object.entries(stored).map(([label, value]) => ({
            label,
            value: String(value ?? ''),
        }));
    }

    if (props.task.expected_measurement_label) {
        return [
            {
                label: props.task.expected_measurement_label,
                value: props.task.expected_measurement_value ?? '',
            },
        ];
    }

    return [];
}

function defaultMaterials(): MaterialConsumptionDraft[] {
    return props.materials.map((material) => ({
        selected: true,
        task_material_id: material.id ?? null,
        inventory_item_id: material.inventory_item_id ?? null,
        name: material.name,
        quantity: String(material.quantity ?? 1),
        unit: material.unit ?? '',
        cost_minor: material.cost_minor ?? null,
        currency: material.currency ?? null,
        stock: Number(material.stock ?? 0),
    }));
}

function buildInitial(): FinalizeFormModel {
    return {
        completed_date: localTodayIso(),
        completed_time: currentTime(),
        completed_by_member_id:
            props.occurrence?.assigned_member_id ??
            props.task.assigned_member_id ??
            '',
        real_duration_minutes: defaultDuration(),
        result: 'correct',
        final_equipment_status: '',
        notes: props.occurrence?.notes ?? '',
        measurements: defaultMeasurements(),
        materials: defaultMaterials(),
        real_cost: '',
        currency: props.task.currency ?? 'EUR',
        paid_by_member_id: '',
        economy_link: {
            transaction_id: props.task.economic_transaction_id ?? '',
            new_expense: null,
        },
        create_follow_up: false,
        follow_up_title: '',
        follow_up_due_date: '',
    };
}

const form = useForm<FinalizeFormModel>(
    'post',
    finalizeTask.url({ household: props.household.id, task: props.task.id }),
    buildInitial(),
);

const errorsMap = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const errorEntries = computed(() =>
    Object.entries(errorsMap.value)
        .filter(([, message]) => Boolean(message))
        .map(([key, message]) => ({
            key,
            label: key.replaceAll('_', ' ').replaceAll('.', ' · '),
            message: String(message),
        })),
);

const draftKey = computed(() =>
    executionDraftKey(props.task.id, props.occurrence?.id),
);

const selectedTransaction = computed(() =>
    economicTransactions.value.find(
        (transaction) => transaction.id === form.economy_link.transaction_id,
    ),
);

const transactionLink = computed(() =>
    form.economy_link.transaction_id
        ? `/households/${props.household.id}/economy/${form.economy_link.transaction_id}`
        : null,
);

const linkedExpenseSummary = computed(() => {
    if (selectedTransaction.value) {
        return t('tasks.finalize.linkedExpenseSummary', {
            title: selectedTransaction.value.title,
            amount: formatTaskMoney(
                selectedTransaction.value.amount_minor,
                selectedTransaction.value.currency,
                locale.value,
            ),
        });
    }

    if (form.economy_link.new_expense) {
        const amount =
            parseOptionalNumber(form.economy_link.new_expense.amount) ?? 0;

        return t('tasks.finalize.linkedExpenseSummary', {
            title: form.economy_link.new_expense.title,
            amount: formatTaskMoney(
                Math.round(amount * 100),
                form.economy_link.new_expense.currency,
                locale.value,
            ),
        });
    }

    return t('tasks.finalize.noExpense');
});

const stockSummary = computed(() => {
    const selected = form.materials.filter((material) => material.selected);

    if (selected.length === 0) {
        return t('tasks.finalize.noStock');
    }

    return selected
        .map(
            (material) =>
                `${material.name} (${material.quantity} ${material.unit})`,
        )
        .join(' · ');
});

const materialLocation = (material: MaterialConsumptionDraft): string => {
    if (!material.inventory_item_id) {
        return '';
    }

    const item = props.options.inventory_items.find(
        (entry) => entry.id === material.inventory_item_id,
    );

    return item?.location_names.join(' > ') ?? '';
};

function stockAfter(material: MaterialConsumptionDraft): number {
    const before = Number(material.stock ?? 0);
    const quantity = Number(material.quantity || 0);

    return Math.max(0, Math.round((before - quantity) * 100) / 100);
}

function stockLine(material: MaterialConsumptionDraft): string {
    const location = materialLocation(material);
    const before = material.stock;
    const after = stockAfter(material);

    return location
        ? t('tasks.finalize.materialStock', {
              location,
              before,
              after,
              unit: material.unit,
          })
        : t('tasks.finalize.materialStockNoLocation', {
              before,
              after,
              unit: material.unit,
          });
}

function setEconomicLink(value: InventoryEconomicLinkDraft): void {
    form.economy_link = {
        transaction_id: value.transaction_id,
        new_expense: value.new_expense
            ? {
                  title: value.new_expense.title,
                  amount: value.new_expense.amount,
                  currency: value.new_expense.currency || 'EUR',
                  occurred_at: value.new_expense.occurred_at,
              }
            : null,
    };
}

function buildPayload(): Record<string, unknown> {
    const measurements: Record<string, string> = {};

    for (const row of form.measurements) {
        const label = row.label.trim();
        const value = row.value.trim();

        if (label !== '' && value !== '') {
            measurements[label] = value;
        }
    }

    const consumed = form.materials
        .filter((material) => material.selected)
        .map((material) => ({
            ...(material.task_material_id
                ? { task_material_id: material.task_material_id }
                : {}),
            inventory_item_id: material.inventory_item_id || null,
            name: material.name,
            quantity: parseOptionalNumber(material.quantity) ?? 0,
            unit: material.unit || null,
            cost_minor: material.cost_minor ?? null,
            currency: material.currency ?? null,
        }));
    const newExpense = form.economy_link.new_expense
        ? {
              title: form.economy_link.new_expense.title.trim(),
              amount:
                  parseOptionalNumber(form.economy_link.new_expense.amount) ??
                  0,
              currency: form.economy_link.new_expense.currency || 'EUR',
              occurred_at: form.economy_link.new_expense.occurred_at || null,
          }
        : null;
    let realCostMinor = decimalToMinor(form.real_cost);

    if (newExpense && newExpense.amount > 0) {
        realCostMinor = Math.round(newExpense.amount * 100);
    }

    const payload: Record<string, unknown> = {
        occurrence_id: props.occurrence?.id ?? null,
        completed_at: combineDateAndTime(
            form.completed_date,
            form.completed_time,
        ),
        completed_by_member_id: form.completed_by_member_id || null,
        real_duration_minutes: parseOptionalNumber(form.real_duration_minutes),
        result: form.result,
        final_equipment_status: form.final_equipment_status.trim() || null,
        measurements,
        notes: form.notes.trim() || null,
        real_cost_minor: realCostMinor,
        currency: form.currency.trim().toUpperCase() || 'EUR',
        paid_by_member_id: form.paid_by_member_id || null,
        economic_transaction_id: form.economy_link.transaction_id || null,
        new_expense: newExpense,
        materials: consumed,
        create_follow_up: form.create_follow_up,
        follow_up_due_date: form.create_follow_up
            ? form.follow_up_due_date || null
            : null,
        follow_up_title:
            form.create_follow_up && form.follow_up_title.trim() !== ''
                ? form.follow_up_title.trim()
                : null,
    };

    if (pendingDocuments.value.length > 0 || linkedDocuments.value.length > 0) {
        payload.documents = pendingDocuments.value.map(
            (document) => document.file,
        );
        payload.document_meta = pendingDocuments.value.map((document) => ({
            kind: document.kind,
            title: document.title.trim() || null,
        }));
        payload.linked_documents = linkedDocuments.value.map((document) => ({
            linked_document_type: document.linked_document_type,
            linked_document_id: document.linked_document_id,
            kind: document.kind,
            title: document.title,
        }));
    }

    return payload;
}

form.transform(() => buildPayload());

function submit(): void {
    form.clearErrors();

    const hasMeasurement = form.measurements.some(
        (row) => row.label.trim() !== '' && row.value.trim() !== '',
    );

    if (props.task.measurement_mandatory && !hasMeasurement) {
        form.setError('measurements', t('tasks.finalize.measurementMandatory'));

        return;
    }

    form.transform(() => buildPayload());
    form.post(
        finalizeTask.url({
            household: props.household.id,
            task: props.task.id,
        }),
        {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                if (typeof window !== 'undefined') {
                    window.sessionStorage.removeItem(draftKey.value);
                }
            },
        },
    );
}

onMounted(async () => {
    const draft = readExecutionDraft(draftKey.value);

    if (!draft) {
        return;
    }

    let restored = false;

    if (draft.measurements.length > 0) {
        form.measurements = draft.measurements;
        restored = true;
    }

    if (draft.notes) {
        form.notes = draft.notes;
        restored = true;
    }

    if (draft.photos.length > 0) {
        const files = await draftPhotosToTaskFiles(draft.photos);

        if (files.length > 0) {
            pendingDocuments.value = [
                ...pendingDocuments.value,
                ...files.map((file) => ({
                    file,
                    kind: 'photo',
                    title: file.name,
                })),
            ];
            restored = true;
        }
    }

    restoredDraft.value = restored;
});
</script>

<template>
    <Head :title="t('tasks.finalize.title')" />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="`/households/${household.id}/tasks/${task.id}`"
        :back-label="t('tasks.common.back')"
        :title="t('tasks.finalize.title')"
        :subtitle="t('tasks.finalize.subtitle', { title: task.title })"
    >
        <template #actions>
            <Button
                type="button"
                :disabled="form.processing || !can.write"
                @click="submit"
            >
                <CheckCircle2 aria-hidden="true" />
                {{
                    form.processing
                        ? t('tasks.finalize.saving')
                        : t('tasks.finalize.submit')
                }}
            </Button>
        </template>

        <div class="grid grid-cols-12 items-start gap-5">
            <div class="col-span-12 flex flex-col gap-5 lg:col-span-8">
                <p
                    v-if="restoredDraft"
                    class="rounded-md border border-primary/30 bg-primary/5 px-3 py-2 font-body text-body-sm text-foreground"
                >
                    {{ t('tasks.finalize.draftRestored') }}
                </p>

                <div
                    v-if="occurrence?.status === 'completed'"
                    class="rounded-md border border-warning/40 bg-warning/10 px-3 py-2 font-body text-body-sm text-foreground"
                >
                    {{ t('tasks.finalize.alreadyCompleted') }}
                </div>

                <div
                    v-if="errorEntries.length > 0"
                    role="alert"
                    class="flex flex-col gap-2 rounded-lg border border-destructive/40 bg-destructive/10 p-4"
                >
                    <p class="font-label text-label-md text-destructive">
                        {{ t('tasks.form.errorSummaryTitle') }}
                    </p>
                    <ul class="flex list-disc flex-col gap-1 pl-5">
                        <li
                            v-for="entry in errorEntries"
                            :key="entry.key"
                            class="font-body text-body-sm text-destructive"
                        >
                            {{ entry.label }}: {{ entry.message }}
                        </li>
                    </ul>
                </div>

                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <h2 class="font-title text-title-md text-foreground">
                        {{ t('tasks.finalize.realDataTitle') }}
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="finalize-date">
                                {{ t('tasks.finalize.realDate') }}
                            </Label>
                            <DatePicker
                                id="finalize-date"
                                v-model="form.completed_date"
                            />
                            <InputError :message="errorsMap.completed_at" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-time">
                                {{ t('tasks.finalize.realTime') }}
                            </Label>
                            <Input
                                id="finalize-time"
                                v-model="form.completed_time"
                                type="time"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-member">
                                {{ t('tasks.finalize.performedBy') }}
                            </Label>
                            <Select
                                :model-value="
                                    form.completed_by_member_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.completed_by_member_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="finalize-member">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'tasks.finalize.performedByPlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{ t('tasks.members.unassigned') }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="member in options.members"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ memberName(member) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="errorsMap.completed_by_member_id"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-duration">
                                {{ t('tasks.finalize.durationLabel') }}
                            </Label>
                            <Input
                                id="finalize-duration"
                                :model-value="
                                    numberInputValue(form.real_duration_minutes)
                                "
                                type="number"
                                min="0"
                                step="1"
                                @update:model-value="
                                    (value) =>
                                        (form.real_duration_minutes =
                                            numberInputValue(value))
                                "
                            />
                            <InputError
                                :message="errorsMap.real_duration_minutes"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-result">
                                {{ t('tasks.finalize.resultLabel') }}
                            </Label>
                            <Select v-model="form.result">
                                <SelectTrigger id="finalize-result">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'tasks.finalize.resultPlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in resultOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errorsMap.result" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-equipment-status">
                                {{ t('tasks.finalize.finalEquipmentStatus') }}
                            </Label>
                            <Input
                                id="finalize-equipment-status"
                                v-model="form.final_equipment_status"
                                maxlength="100"
                                :placeholder="
                                    t(
                                        'tasks.finalize.finalEquipmentStatusPlaceholder',
                                    )
                                "
                            />
                        </div>
                        <div class="grid gap-1.5 sm:col-span-2">
                            <Label for="finalize-notes">
                                {{ t('tasks.finalize.notesLabel') }}
                            </Label>
                            <Textarea
                                id="finalize-notes"
                                v-model="form.notes"
                                rows="3"
                                maxlength="5000"
                                :placeholder="
                                    t('tasks.finalize.notesPlaceholder')
                                "
                            />
                        </div>
                    </div>
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.measurementTitle') }}
                        </h2>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.finalize.measurementHint') }}
                        </p>
                    </div>
                    <p
                        v-if="task.measurement_mandatory"
                        class="font-caption text-caption text-warning-foreground"
                    >
                        {{ t('tasks.finalize.measurementMandatory') }}
                    </p>
                    <TaskMeasurementRows
                        v-model="form.measurements"
                        :label-placeholder="
                            t('tasks.finalize.measurementLabel')
                        "
                        :value-placeholder="
                            t('tasks.finalize.measurementValue')
                        "
                        :error="errorsMap.measurements"
                    />
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.materialTitle') }}
                        </h2>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.finalize.materialHint') }}
                        </p>
                    </div>
                    <p
                        v-if="form.materials.length === 0"
                        class="font-body text-body-sm text-muted-foreground"
                    >
                        {{ t('tasks.finalize.materialEmpty') }}
                    </p>
                    <div v-else class="flex flex-col gap-2">
                        <div
                            v-for="(material, index) in form.materials"
                            :key="
                                material.task_material_id ?? `material-${index}`
                            "
                            class="flex flex-col gap-2 rounded-md border border-border bg-background p-3"
                        >
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="material.selected"
                                    type="checkbox"
                                    class="mt-1 size-4 accent-primary"
                                />
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block font-label text-label-md text-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.finalize.materialDiscount',
                                                {
                                                    name: material.name,
                                                    quantity: material.quantity,
                                                    unit: material.unit,
                                                },
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="block font-caption text-caption text-muted-foreground"
                                    >
                                        {{ stockLine(material) }}
                                    </span>
                                </span>
                            </label>
                            <div class="flex items-center gap-2 pl-7">
                                <Input
                                    :model-value="
                                        numberInputValue(material.quantity)
                                    "
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    class="w-28"
                                    :disabled="!material.selected"
                                    :aria-label="
                                        t('tasks.finalize.materialQuantity')
                                    "
                                    @update:model-value="
                                        (value) =>
                                            (material.quantity =
                                                numberInputValue(value))
                                    "
                                />
                                <span
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ material.unit }}
                                </span>
                                <span
                                    v-if="
                                        errorsMap[`materials.${index}.quantity`]
                                    "
                                    class="font-caption text-caption text-destructive"
                                >
                                    {{
                                        errorsMap[`materials.${index}.quantity`]
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <InputError :message="errorsMap.materials" />
                </section>

                <section
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.economyTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.finalize.economyDescription') }}
                        </p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label for="finalize-real-cost">
                                {{ t('tasks.finalize.realCost') }}
                            </Label>
                            <Input
                                id="finalize-real-cost"
                                :model-value="numberInputValue(form.real_cost)"
                                type="number"
                                min="0"
                                step="0.01"
                                @update:model-value="
                                    (value) =>
                                        (form.real_cost =
                                            numberInputValue(value))
                                "
                            />
                            <InputError :message="errorsMap.real_cost_minor" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-currency">
                                {{ t('tasks.finalize.currency') }}
                            </Label>
                            <Input
                                id="finalize-currency"
                                v-model="form.currency"
                                maxlength="3"
                            />
                            <InputError :message="errorsMap.currency" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="finalize-paid-by">
                                {{ t('tasks.finalize.paidBy') }}
                            </Label>
                            <Select
                                :model-value="
                                    form.paid_by_member_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.paid_by_member_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="finalize-paid-by">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'tasks.finalize.paidByPlaceholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t(
                                                'tasks.finalize.paidByPlaceholder',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="member in options.members"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ memberName(member) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="errorsMap.paid_by_member_id"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label>
                            {{ t('tasks.finalize.linkedExpenseLabel') }}
                        </Label>
                        <EconomicLinkPicker
                            :model-value="form.economy_link"
                            :transactions="economicTransactions"
                            :currency="form.currency"
                            :errors="errorsMap"
                            @update:model-value="setEconomicLink"
                        />
                        <div
                            v-if="selectedTransaction && transactionLink"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                        >
                            <span
                                class="min-w-0 truncate font-caption text-caption text-muted-foreground"
                            >
                                {{ linkedExpenseSummary }}
                            </span>
                            <div class="flex items-center gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    @click="
                                        form.economy_link = {
                                            transaction_id: '',
                                            new_expense: null,
                                        }
                                    "
                                >
                                    {{ t('tasks.finalize.changeExpense') }}
                                </Button>
                                <Button as-child variant="outline" size="xs">
                                    <a
                                        :href="transactionLink"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink aria-hidden="true" />
                                        {{ t('tasks.finalize.viewExpense') }}
                                    </a>
                                </Button>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4 sm:p-5"
                >
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.documentsTitle') }}
                        </h2>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.finalize.documentsDescription') }}
                        </p>
                    </div>
                    <TaskDocumentsField
                        v-model:uploads="pendingDocuments"
                        v-model:linked="linkedDocuments"
                        :household-id="household.id"
                        :existing="existingDocuments"
                        :candidates="documentCandidates"
                        :errors="errorsMap"
                    />
                </section>
            </div>

            <aside class="col-span-12 lg:col-span-4">
                <div class="flex flex-col gap-4 lg:sticky lg:top-6">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.summaryTitle') }}
                        </h2>
                        <dl class="flex flex-col gap-2">
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.finalize.summaryEquipment') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        task.inventory_item?.name ??
                                        t('tasks.finalize.noEquipment')
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.finalize.summaryFinalStatus') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        form.final_equipment_status.trim() ||
                                        t('tasks.finalize.noStatus')
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        t('tasks.finalize.summaryLinkedExpense')
                                    }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ linkedExpenseSummary }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.finalize.summaryStock') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ stockSummary }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.finalize.nextRecurrenceTitle') }}
                        </h2>
                        <p
                            v-if="next_recurrence_date"
                            class="font-label text-label-md text-primary"
                        >
                            {{
                                formatTaskDate(next_recurrence_date, locale, {
                                    weekday: 'short',
                                })
                            }}
                        </p>
                        <p
                            v-else
                            class="font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('tasks.finalize.nextRecurrenceNone') }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.finalize.nextRecurrenceHint') }}
                        </p>
                    </section>

                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <label class="flex items-start gap-2">
                            <input
                                v-model="form.create_follow_up"
                                type="checkbox"
                                class="mt-1 size-4 accent-primary"
                            />
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('tasks.finalize.followUpToggle') }}
                            </span>
                        </label>
                        <template v-if="form.create_follow_up">
                            <div class="grid gap-1.5">
                                <Label for="follow-up-title">
                                    {{ t('tasks.finalize.followUpTitle') }}
                                </Label>
                                <Input
                                    id="follow-up-title"
                                    v-model="form.follow_up_title"
                                    maxlength="255"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="follow-up-date">
                                    {{ t('tasks.finalize.followUpDue') }}
                                </Label>
                                <DatePicker
                                    id="follow-up-date"
                                    v-model="form.follow_up_due_date"
                                />
                            </div>
                        </template>
                    </section>

                    <Button
                        type="button"
                        :disabled="form.processing || !can.write"
                        @click="submit"
                    >
                        <CheckCircle2 aria-hidden="true" />
                        {{
                            form.processing
                                ? t('tasks.finalize.saving')
                                : t('tasks.finalize.submit')
                        }}
                    </Button>
                </div>
            </aside>
        </div>
    </TasksSubpageHeader>
</template>
