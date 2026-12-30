<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDown,
    ArrowUp,
    ExternalLink,
    MapPin,
    Search,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import EconomicLinkPicker from '@/components/inventory/EconomicLinkPicker.vue';
import TaskChecklistBuilder from '@/components/tasks/TaskChecklistBuilder.vue';
import TaskContactPicker from '@/components/tasks/TaskContactPicker.vue';
import TaskDocumentsField from '@/components/tasks/TaskDocumentsField.vue';
import TaskFormBlock from '@/components/tasks/TaskFormBlock.vue';
import TaskInventoryItemPicker from '@/components/tasks/TaskInventoryItemPicker.vue';
import TaskLocationPicker from '@/components/tasks/TaskLocationPicker.vue';
import TaskMaterialsBuilder from '@/components/tasks/TaskMaterialsBuilder.vue';
import TaskRecurrenceFields from '@/components/tasks/TaskRecurrenceFields.vue';
import TaskRemindersBuilder from '@/components/tasks/TaskRemindersBuilder.vue';
import TaskSaveTemplateModal from '@/components/tasks/TaskSaveTemplateModal.vue';
import type { SaveTemplatePayload } from '@/components/tasks/TaskSaveTemplateModal.vue';
import TasksSubpageHeader from '@/components/tasks/TasksSubpageHeader.vue';
import { Badge } from '@/components/ui/badge';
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
    dateFromDateTime,
    decimalToMinor,
    formatMinutes,
    formatTaskDate,
    formatTaskTime,
    incidentSeverityLabel,
    localTodayIso,
    maintenanceTypeLabel,
    memberLabel,
    memberName,
    numberInputValue,
    parseOptionalNumber,
    taskCategoryLabel,
    taskKindLabel,
    taskPriorityLabel,
    taskStateLabel,
    timeFromDateTime,
} from '@/lib/tasks';
import {
    index as tasksIndex,
    show as taskShow,
    store as taskStore,
    update as taskUpdate,
} from '@/routes/households/tasks';
import type {
    InventoryEconomicLinkDraft,
    InventoryLinkableDocument,
} from '@/types';
import type {
    TaskBreadcrumb,
    TaskCategory,
    TaskChecklistStepDraft,
    TaskDocumentRow,
    TaskEconomyLinkFormDraft,
    TaskExecutionMode,
    TaskFormOptions,
    TaskKind,
    TaskLinkedDocumentDraft,
    TaskMaintenanceType,
    TaskMaterialDraft,
    TaskNewContactDraft,
    TaskPendingDocument,
    TaskPrefill,
    TaskPriority,
    TaskRecord,
    TaskRecurrenceDraft,
    TaskReminderDraft,
    TaskRoutineMode,
    TaskState,
} from '@/types/tasks';

type BlockKey =
    | 'rec'
    | 'rot'
    | 'chk'
    | 'eq'
    | 'maint'
    | 'mat'
    | 'pro'
    | 'eco'
    | 'docs'
    | 'rem';

const BLOCK_KEYS: BlockKey[] = [
    'rec',
    'rot',
    'chk',
    'eq',
    'maint',
    'mat',
    'pro',
    'eco',
    'docs',
    'rem',
];

interface TaskFormModel {
    title: string;
    kind: TaskKind;
    routine_mode: TaskRoutineMode;
    description: string;
    category: string;
    priority: TaskPriority;
    state: TaskState;
    due_date: string;
    due_time: string;
    assigned_member_id: string;
    estimated_minutes: string;
    execution_mode: TaskExecutionMode;
    recurrence: TaskRecurrenceDraft;
    rotation_member_ids: string[];
    checklist_steps: TaskChecklistStepDraft[];
    inventory_item_id: string;
    location_id: string;
    maintenance_type: string;
    expected_measurement_label: string;
    expected_measurement_value: string;
    expected_measurement_unit: string;
    measurement_mandatory: boolean;
    incident_id: string;
    materials: TaskMaterialDraft[];
    professional_contact_id: string;
    appointment_date: string;
    appointment_time: string;
    new_professional_contact: TaskNewContactDraft | null;
    budget: string;
    material_cost: string;
    economy_link: TaskEconomyLinkFormDraft;
    reminder_rules: TaskReminderDraft[];
    template_name: string;
    template_description: string;
    template_suggested_frequency: string;
    save_as_template: boolean;
}

const props = defineProps<{
    household: { id: string; name: string };
    breadcrumbs: TaskBreadcrumb[];
    task: TaskRecord | null;
    prefill: TaskPrefill;
    options: TaskFormOptions;
}>();

const { t, te, locale } = useI18n();
const isEdit = computed(() => props.task !== null);

const pendingDocuments = ref<TaskPendingDocument[]>([]);
const linkedDocuments = ref<TaskLinkedDocumentDraft[]>([]);
const removedDocumentIds = ref<string[]>([]);
const saveTemplateOpen = ref(false);
const locationPickerOpen = ref(false);
const incidentQuery = ref('');
const rotationMemberToAdd = ref('');
const templateSubmit = ref(false);

const existingDocuments = computed<TaskDocumentRow[]>(() =>
    ((props.task?.documents ?? []) as TaskDocumentRow[]).filter(
        (document) => !removedDocumentIds.value.includes(document.id),
    ),
);

function removeExistingDocument(id: string): void {
    if (!removedDocumentIds.value.includes(id)) {
        removedDocumentIds.value = [...removedDocumentIds.value, id];
    }
}

const categoryOptions = computed(() =>
    props.options.categories.map((category) => ({
        value: category,
        label: taskCategoryLabel(t, category),
    })),
);

const kindOptions = computed<TaskKind[]>(() => [
    'task',
    'routine',
    'maintenance',
]);

const priorityOptions = computed(() =>
    (['low', 'normal', 'high'] as TaskPriority[]).map((priority) => ({
        value: priority,
        label: taskPriorityLabel(t, priority),
    })),
);

const stateOptions = computed(() =>
    (
        [
            'pending',
            'in_progress',
            'waiting',
            'completed',
            'cancelled',
            'archived',
        ] as TaskState[]
    ).map((state) => ({
        value: state,
        label: taskStateLabel(t, state),
    })),
);

const maintenanceTypeOptions = computed(() =>
    (
        [
            'preventive',
            'corrective',
            'technical_review',
            'installation_improvement',
        ] as TaskMaintenanceType[]
    ).map((value) => ({
        value,
        label: maintenanceTypeLabel(t, value),
    })),
);

function initialActiveBlocks(): Record<BlockKey, boolean> {
    const task = props.task;
    const prefill = props.prefill;
    const active: Record<BlockKey, boolean> = {
        rec: false,
        rot: false,
        chk: false,
        eq: false,
        maint: false,
        mat: false,
        pro: false,
        eco: false,
        docs: false,
        rem: false,
    };

    if (task) {
        active.rec = Boolean(
            task.recurrence?.frequency ?? task.recurrence_frequency,
        );
        active.rot = (task.rotation?.member_ids ?? []).length > 0;
        active.chk = (task.checklist_steps ?? []).length > 0;
        active.eq = Boolean(task.inventory_item_id || task.location_id);
        active.maint = Boolean(
            task.maintenance_type ||
            task.incident_id ||
            task.expected_measurement_label ||
            task.estimated_minutes,
        );
        active.mat = (task.materials ?? []).length > 0;
        active.pro = Boolean(
            task.professional_contact_id || task.appointment_at,
        );
        active.eco =
            Boolean(
                task.budget_minor !== null && task.budget_minor !== undefined,
            ) ||
            Boolean(
                task.material_cost_minor !== null &&
                task.material_cost_minor !== undefined,
            ) ||
            Boolean(task.economic_transaction_id);
        active.docs = (task.documents ?? []).length > 0;
        active.rem = (task.reminder_rules ?? []).length > 0;
    } else {
        active.eq = Boolean(prefill.inventory_item_id || prefill.location_id);
        active.maint = Boolean(prefill.incident_id);
    }

    return active;
}

function initialOpenBlocks(): Record<BlockKey, boolean> {
    const open: Record<BlockKey, boolean> = {
        rec: false,
        rot: false,
        chk: false,
        eq: false,
        maint: false,
        mat: false,
        pro: false,
        eco: false,
        docs: false,
        rem: false,
    };

    if (!props.task) {
        open.eq = Boolean(
            props.prefill.inventory_item_id || props.prefill.location_id,
        );
        open.maint = Boolean(props.prefill.incident_id);
    }

    return open;
}

function normalizeKind(value: string | undefined): TaskKind {
    return value === 'routine' || value === 'maintenance' ? value : 'task';
}

function normalizeCategory(value: string | undefined): string {
    return value && (props.options.categories as string[]).includes(value)
        ? value
        : '';
}

function buildInitial(): TaskFormModel {
    const task = props.task;
    const prefill = props.prefill;
    const recurrence = task?.recurrence;
    const frequency = recurrence?.frequency ?? task?.recurrence_frequency;
    const startsAt =
        recurrence?.starts_at ??
        task?.recurrence_starts_at ??
        task?.due_date ??
        prefill.due_date ??
        localTodayIso();
    const rotationIds =
        task?.rotation?.member_ids ??
        (task?.rotation?.members ?? []).map(
            (member) => member.household_member_id,
        );

    return {
        title: task?.title ?? '',
        kind: task ? task.kind : normalizeKind(prefill.kind),
        routine_mode: task?.routine_mode ?? 'scheduled',
        description: task?.description ?? '',
        category: task
            ? (task.category ?? '')
            : normalizeCategory(prefill.category),
        priority: task?.priority ?? 'normal',
        state: task?.state ?? 'pending',
        due_date: task?.due_date ?? prefill.due_date ?? '',
        due_time: task?.due_time ? task.due_time.slice(0, 5) : '',
        assigned_member_id: task?.assigned_member_id ?? '',
        estimated_minutes:
            task?.estimated_minutes !== null &&
            task?.estimated_minutes !== undefined
                ? String(task.estimated_minutes)
                : '',
        execution_mode: task?.execution_mode ?? 'sequential',
        recurrence: {
            mode: recurrence?.mode ?? task?.recurrence_mode ?? 'fixed_calendar',
            frequency: frequency ?? 'daily',
            interval: String(
                recurrence?.interval ?? task?.recurrence_interval ?? 1,
            ),
            starts_at: startsAt,
            weekdays: recurrence?.weekdays ?? task?.recurrence_weekdays ?? [],
            ends_at: recurrence?.ends_at ?? task?.recurrence_ends_at ?? '',
        },
        rotation_member_ids: [...rotationIds],
        checklist_steps: (task?.checklist_steps ?? []).map((step) => ({
            id: step.id,
            title: step.title,
            instructions: step.instructions ?? '',
            assigned_member_id: step.assigned_member_id ?? '',
            estimated_minutes:
                step.estimated_minutes !== null &&
                step.estimated_minutes !== undefined
                    ? String(step.estimated_minutes)
                    : '',
            is_required: Boolean(step.is_required),
        })),
        inventory_item_id:
            task?.inventory_item_id ?? prefill.inventory_item_id ?? '',
        location_id: task?.location_id ?? prefill.location_id ?? '',
        maintenance_type: task?.maintenance_type ?? '',
        expected_measurement_label: task?.expected_measurement_label ?? '',
        expected_measurement_value: task?.expected_measurement_value ?? '',
        expected_measurement_unit: task?.expected_measurement_unit ?? '',
        measurement_mandatory: Boolean(task?.measurement_mandatory),
        incident_id: task?.incident_id ?? prefill.incident_id ?? '',
        materials: (task?.materials ?? []).map((material) => {
            const item = props.options.inventory_items.find(
                (entry) => entry.id === material.inventory_item_id,
            );

            return {
                id: material.id ?? null,
                inventory_item_id: material.inventory_item_id ?? null,
                name: material.name,
                quantity: String(material.quantity),
                unit: material.unit ?? item?.unit ?? '',
                cost_minor: material.cost_minor ?? null,
                currency: material.currency ?? null,
                stock: item?.stock ?? material.stock ?? 0,
                available: item?.available ?? material.available ?? true,
                stock_status:
                    item?.stock_status ?? material.stock_status ?? 'available',
            };
        }),
        professional_contact_id: task?.professional_contact_id ?? '',
        appointment_date: dateFromDateTime(task?.appointment_at),
        appointment_time: timeFromDateTime(task?.appointment_at),
        new_professional_contact: null,
        budget:
            task?.budget_minor !== null && task?.budget_minor !== undefined
                ? (task.budget_minor / 100).toFixed(2)
                : '',
        material_cost:
            task?.material_cost_minor !== null &&
            task?.material_cost_minor !== undefined
                ? (task.material_cost_minor / 100).toFixed(2)
                : '',
        economy_link: {
            transaction_id: task?.economic_transaction_id ?? '',
            new_expense: null,
        },
        reminder_rules: (task?.reminder_rules ?? []).map((rule) => ({
            id: rule.id ?? null,
            offset_minutes: rule.offset_minutes ?? null,
            remind_at: rule.remind_at ?? '',
            recipient_member_ids: [...(rule.recipient_member_ids ?? [])],
        })),
        template_name: '',
        template_description: '',
        template_suggested_frequency: '',
        save_as_template: false,
    };
}

const activeBlocks = ref<Record<BlockKey, boolean>>(initialActiveBlocks());
const openBlocks = ref<Record<BlockKey, boolean>>(initialOpenBlocks());

const method = computed<'post' | 'put'>(() => (isEdit.value ? 'put' : 'post'));
const storeUrl = computed(() => taskStore.url(props.household.id));
const updateUrl = computed(() =>
    props.task
        ? taskUpdate.url({
              household: props.household.id,
              task: props.task.id,
          })
        : storeUrl.value,
);
const submitUrl = computed(() =>
    isEdit.value ? updateUrl.value : storeUrl.value,
);
const cancelHref = computed(() =>
    props.task
        ? taskShow.url({
              household: props.household.id,
              task: props.task.id,
          })
        : tasksIndex.url(props.household.id),
);

const form = useForm<TaskFormModel>(
    method.value,
    submitUrl.value,
    buildInitial(),
);
form.withPrecognition(method.value, submitUrl.value);

const errorsMap = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function activateBlock(key: BlockKey): void {
    activeBlocks.value = { ...activeBlocks.value, [key]: true };
    openBlocks.value = { ...openBlocks.value, [key]: true };
}

function setBlockOpen(key: BlockKey, value: boolean): void {
    openBlocks.value = { ...openBlocks.value, [key]: value };
}

function isConfigured(key: BlockKey): boolean {
    if (key === 'rec') {
        return activeBlocks.value.rec && Boolean(form.recurrence.frequency);
    }

    if (key === 'rot') {
        return form.rotation_member_ids.length > 0;
    }

    if (key === 'chk') {
        return form.checklist_steps.length > 0;
    }

    if (key === 'eq') {
        return Boolean(form.inventory_item_id || form.location_id);
    }

    if (key === 'maint') {
        return Boolean(
            form.maintenance_type ||
            form.incident_id ||
            form.expected_measurement_label ||
            form.estimated_minutes,
        );
    }

    if (key === 'mat') {
        return form.materials.length > 0;
    }

    if (key === 'pro') {
        return Boolean(
            form.professional_contact_id ||
            form.new_professional_contact ||
            form.appointment_date ||
            form.appointment_time,
        );
    }

    if (key === 'eco') {
        return Boolean(
            form.budget ||
            form.material_cost ||
            form.economy_link.transaction_id ||
            form.economy_link.new_expense,
        );
    }

    if (key === 'docs') {
        return (
            existingDocuments.value.length +
                pendingDocuments.value.length +
                linkedDocuments.value.length >
            0
        );
    }

    return form.reminder_rules.length > 0;
}

function blockCountLabel(key: BlockKey): string | null {
    if (key === 'rot' && form.rotation_member_ids.length > 0) {
        return t('tasks.form.counts.rotation', {
            count: form.rotation_member_ids.length,
        });
    }

    if (key === 'chk' && form.checklist_steps.length > 0) {
        return t('tasks.form.counts.steps', {
            count: form.checklist_steps.length,
        });
    }

    if (key === 'eq' && isConfigured('eq')) {
        return t('tasks.form.counts.equipment');
    }

    if (key === 'mat' && form.materials.length > 0) {
        return t('tasks.form.counts.materials', {
            count: form.materials.length,
        });
    }

    if (key === 'pro' && isConfigured('pro')) {
        return t('tasks.form.counts.professional');
    }

    if (key === 'eco') {
        const count =
            (form.economy_link.transaction_id ? 1 : 0) +
            (form.economy_link.new_expense ? 1 : 0);

        return count > 0 ? t('tasks.form.counts.economy', { count }) : null;
    }

    if (key === 'docs') {
        const count =
            existingDocuments.value.length +
            pendingDocuments.value.length +
            linkedDocuments.value.length;

        return count > 0 ? t('tasks.form.counts.documents', { count }) : null;
    }

    if (key === 'rem' && form.reminder_rules.length > 0) {
        return t('tasks.form.counts.reminders', {
            count: form.reminder_rules.length,
        });
    }

    return null;
}

const activeBlockCount = computed(
    () => BLOCK_KEYS.filter((key) => activeBlocks.value[key]).length,
);

const suggestion = computed(() => {
    if (!form.category) {
        return null;
    }

    return props.options.category_suggestions[form.category] ?? null;
});

const suggestedCategoryLabel = computed(() =>
    form.category ? taskCategoryLabel(t, form.category) : '',
);

function activateSuggested(): void {
    if (!suggestion.value) {
        return;
    }

    const nextActive = { ...activeBlocks.value };
    const nextOpen = { ...openBlocks.value };

    for (const block of suggestion.value.blocks) {
        if ((BLOCK_KEYS as string[]).includes(block)) {
            const key = block as BlockKey;
            nextActive[key] = true;
            nextOpen[key] = true;
        }
    }

    activeBlocks.value = nextActive;
    openBlocks.value = nextOpen;
}

const selectedLocationLabel = computed(() => {
    if (!form.location_id) {
        return '';
    }

    const location = props.options.locations.find(
        (entry) => entry.id === form.location_id,
    );

    if (!location) {
        return '';
    }

    return location.breadcrumb_names && location.breadcrumb_names.length > 0
        ? location.breadcrumb_names.join(' > ')
        : location.name;
});

const rotationMembers = computed(() =>
    form.rotation_member_ids.map((memberId) => ({
        id: memberId,
        name:
            memberLabel(t, memberId, props.options.members) ||
            t('tasks.members.unnamed'),
    })),
);

const availableRotationMembers = computed(() =>
    props.options.members.filter(
        (member) => !form.rotation_member_ids.includes(member.id),
    ),
);

function addRotationMember(value: unknown): void {
    const memberId = typeof value === 'string' ? value : '';

    if (memberId && !form.rotation_member_ids.includes(memberId)) {
        form.rotation_member_ids = [...form.rotation_member_ids, memberId];
    }

    rotationMemberToAdd.value = '';
}

function moveRotationMember(index: number, direction: -1 | 1): void {
    const target = index + direction;

    if (target < 0 || target >= form.rotation_member_ids.length) {
        return;
    }

    const next = [...form.rotation_member_ids];
    const [item] = next.splice(index, 1);

    if (item) {
        next.splice(target, 0, item);
    }

    form.rotation_member_ids = next;
}

function removeRotationMember(index: number): void {
    form.rotation_member_ids = form.rotation_member_ids.filter(
        (_, current) => current !== index,
    );
}

const filteredIncidents = computed(() => {
    const term = incidentQuery.value.trim().toLowerCase();

    if (term === '') {
        return props.options.open_incidents;
    }

    return props.options.open_incidents.filter((incident) =>
        `${incident.number} ${incident.title}`.toLowerCase().includes(term),
    );
});

const selectedIncident = computed(() => {
    if (!form.incident_id) {
        return null;
    }

    const fromOptions = props.options.open_incidents.find(
        (incident) => incident.id === form.incident_id,
    );

    if (fromOptions) {
        return {
            id: fromOptions.id,
            number: fromOptions.number,
            title: fromOptions.title,
            severity: fromOptions.severity,
        };
    }

    const linked = props.task?.incident;

    if (linked && linked.id === form.incident_id) {
        return {
            id: linked.id,
            number: linked.number,
            title: linked.title,
            severity: linked.severity,
        };
    }

    return null;
});

const selectedEconomicTransaction = computed(() => {
    if (!form.economy_link.transaction_id) {
        return null;
    }

    return (
        (props.options.economic_transactions ?? []).find(
            (transaction) =>
                transaction.id === form.economy_link.transaction_id,
        ) ?? null
    );
});

const economicTransactionLink = computed(() =>
    form.economy_link.transaction_id
        ? `/households/${props.household.id}/economy/${form.economy_link.transaction_id}`
        : null,
);

const summaryDateTime = computed(() => {
    const parts: string[] = [];

    if (form.due_date) {
        parts.push(formatTaskDate(form.due_date, locale.value));
    }

    if (form.due_time) {
        parts.push(formatTaskTime(form.due_time));
    }

    return parts.join(' · ');
});

const summaryAssignee = computed(() =>
    form.assigned_member_id
        ? memberLabel(t, form.assigned_member_id, props.options.members)
        : t('tasks.form.noAssignee'),
);

const summaryDuration = computed(() => {
    const estimatedMinutes = parseOptionalNumber(form.estimated_minutes);

    if (estimatedMinutes !== null) {
        return formatMinutes(t, estimatedMinutes);
    }

    const stepMinutes = form.checklist_steps.reduce(
        (total, step) =>
            total + (parseOptionalNumber(step.estimated_minutes) ?? 0),
        0,
    );

    return stepMinutes > 0
        ? formatMinutes(t, stepMinutes)
        : t('tasks.form.summary.noDuration');
});

const summaryKind = computed(() =>
    form.kind === 'routine' && form.routine_mode === 'on_demand'
        ? `${taskKindLabel(t, form.kind)} · ${t('tasks.routineModes.on_demand')}`
        : taskKindLabel(t, form.kind),
);

function errorFieldLabel(key: string): string {
    const base = key.split('.')[0] ?? key;
    const localeKey = `tasks.form.errorFields.${base}`;

    return te(localeKey) ? t(localeKey) : base.replaceAll('_', ' ');
}

function errorLabel(key: string): string {
    const parts = key.split('.');

    if (parts.length === 1) {
        return errorFieldLabel(key);
    }

    const group = errorFieldLabel(parts[0] ?? key);
    const maybeIndex = parts[1] ?? '';

    if (/^\d+$/.test(maybeIndex)) {
        const field = parts[2] ?? '';

        return field === ''
            ? `${group} #${Number(maybeIndex) + 1}`
            : `${group} #${Number(maybeIndex) + 1} · ${errorFieldLabel(field)}`;
    }

    return `${group} · ${errorFieldLabel(parts.slice(1).join('.'))}`;
}

interface ErrorEntry {
    key: string;
    label: string;
    message: string;
}

const errorEntries = computed<ErrorEntry[]>(() =>
    Object.entries(errorsMap.value)
        .filter(([, message]) => Boolean(message))
        .map(([key, message]) => ({
            key,
            label: errorLabel(key),
            message: String(message),
        })),
);

function buildPayload(saveAsTemplate: boolean): Record<string, unknown> {
    const active = activeBlocks.value;
    const checklist = active.chk
        ? form.checklist_steps.map((step, index) => ({
              ...(step.id ? { id: step.id } : {}),
              title: step.title.trim(),
              instructions: step.instructions.trim() || null,
              assigned_member_id: step.assigned_member_id || null,
              estimated_minutes: parseOptionalNumber(step.estimated_minutes),
              is_required: step.is_required,
              position: index,
          }))
        : [];
    const materials = active.mat
        ? form.materials.map((material, index) => ({
              ...(material.id ? { id: material.id } : {}),
              inventory_item_id: material.inventory_item_id || null,
              name: material.name.trim(),
              quantity: Number(material.quantity || 0),
              unit: material.unit || null,
              cost_minor: material.cost_minor ?? null,
              currency: material.currency ?? null,
              position: index,
          }))
        : [];
    const reminderRules = active.rem
        ? form.reminder_rules.map((rule) => ({
              ...(rule.id ? { id: rule.id } : {}),
              offset_minutes: rule.remind_at ? null : rule.offset_minutes,
              remind_at: rule.remind_at || null,
              is_active: true,
              recipient_member_ids: rule.recipient_member_ids,
          }))
        : [];
    const recurrence = active.rec
        ? {
              mode: form.recurrence.mode,
              frequency: form.recurrence.frequency,
              interval: Math.max(1, Number(form.recurrence.interval || 1)),
              starts_at: form.recurrence.starts_at || null,
              weekdays:
                  form.recurrence.frequency === 'weekly'
                      ? form.recurrence.weekdays
                      : [],
              ends_at: form.recurrence.ends_at || null,
          }
        : {
              mode: null,
              frequency: null,
              interval: null,
              starts_at: null,
              weekdays: [],
              ends_at: null,
          };
    const appointmentAt =
        active.pro && form.appointment_date
            ? combineDateAndTime(form.appointment_date, form.appointment_time)
            : null;
    const newContact =
        active.pro &&
        !form.professional_contact_id &&
        form.new_professional_contact
            ? {
                  display_name:
                      form.new_professional_contact.display_name.trim(),
                  type: form.new_professional_contact.type.trim() || null,
                  email: form.new_professional_contact.email.trim() || null,
                  phone: form.new_professional_contact.phone.trim() || null,
              }
            : null;
    const newExpense =
        active.eco && form.economy_link.new_expense
            ? {
                  title: form.economy_link.new_expense.title.trim(),
                  amount: Number(form.economy_link.new_expense.amount || 0),
                  currency: form.economy_link.new_expense.currency || 'EUR',
                  occurred_at:
                      form.economy_link.new_expense.occurred_at || null,
              }
            : null;

    const payload: Record<string, unknown> = {
        title: form.title.trim(),
        kind: form.kind,
        routine_mode: form.kind === 'routine' ? form.routine_mode : null,
        description: form.description.trim() || null,
        category: form.category || null,
        priority: form.priority,
        state: form.state,
        due_date: form.due_date || null,
        due_time: form.due_time || null,
        assigned_member_id: form.assigned_member_id || null,
        estimated_minutes: parseOptionalNumber(form.estimated_minutes),
        execution_mode: form.execution_mode,
        recurrence,
        rotation: {
            member_ids: active.rot ? form.rotation_member_ids : [],
        },
        checklist_steps: checklist,
        inventory_item_id: active.eq ? form.inventory_item_id || null : null,
        location_id: active.eq ? form.location_id || null : null,
        maintenance_type:
            active.maint && form.maintenance_type
                ? form.maintenance_type
                : null,
        expected_measurement_label:
            active.maint && form.expected_measurement_label.trim() !== ''
                ? form.expected_measurement_label.trim()
                : null,
        expected_measurement_value:
            active.maint && form.expected_measurement_value.trim() !== ''
                ? form.expected_measurement_value.trim()
                : null,
        expected_measurement_unit:
            active.maint && form.expected_measurement_unit.trim() !== ''
                ? form.expected_measurement_unit.trim()
                : null,
        measurement_mandatory: active.maint
            ? form.measurement_mandatory
            : false,
        incident_id: active.maint && form.incident_id ? form.incident_id : null,
        materials,
        professional_contact_id: active.pro
            ? form.professional_contact_id || null
            : null,
        new_professional_contact: newContact,
        appointment_at: appointmentAt,
        budget_minor: active.eco ? decimalToMinor(form.budget) : null,
        material_cost_minor: active.eco
            ? decimalToMinor(form.material_cost)
            : null,
        currency: 'EUR',
        economic_transaction_id: active.eco
            ? form.economy_link.transaction_id || null
            : null,
        new_expense: newExpense,
        reminder_rules: reminderRules,
        save_as_template: saveAsTemplate,
        template_name: saveAsTemplate ? form.template_name.trim() : null,
        template_description: saveAsTemplate
            ? form.template_description.trim() || null
            : null,
        template_suggested_frequency: saveAsTemplate
            ? form.template_suggested_frequency.trim() || null
            : null,
    };

    if (
        active.docs &&
        (pendingDocuments.value.length > 0 || linkedDocuments.value.length > 0)
    ) {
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

    if (active.docs && removedDocumentIds.value.length > 0) {
        payload.remove_document_ids = [...removedDocumentIds.value];
    }

    return payload;
}

form.transform(() => buildPayload(templateSubmit.value));

function submit(saveAsTemplate = false): void {
    templateSubmit.value = saveAsTemplate;
    form.clearErrors();
    form.transform(() => buildPayload(saveAsTemplate));

    if (isEdit.value) {
        form.put(updateUrl.value, {
            preserveScroll: true,
            forceFormData: true,
        });

        return;
    }

    form.post(storeUrl.value, {
        preserveScroll: true,
        forceFormData: true,
    });
}

function confirmSaveTemplate(payload: SaveTemplatePayload): void {
    form.template_name = payload.name;
    form.template_description = payload.description;
    form.template_suggested_frequency = payload.suggested_frequency;
    saveTemplateOpen.value = false;
    submit(true);
}

function setKind(kind: TaskKind): void {
    form.kind = kind;
}

function openLocationPicker(): void {
    locationPickerOpen.value = true;
}

function clearLocation(): void {
    form.location_id = '';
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

const economicTransactions = computed(
    () => props.options.economic_transactions ?? [],
);
const documentCandidates = computed<InventoryLinkableDocument[]>(
    () => props.options.linkable_documents ?? [],
);
</script>

<template>
    <Head
        :title="
            isEdit ? t('tasks.form.editTitle') : t('tasks.form.createTitle')
        "
    />

    <TasksSubpageHeader
        :breadcrumbs="breadcrumbs"
        :back-href="cancelHref"
        :back-label="t('tasks.form.cancel')"
        :title="
            isEdit ? t('tasks.form.editTitle') : t('tasks.form.createTitle')
        "
        :subtitle="t('tasks.form.subtitle')"
        :header-class="'px-4 py-5 sm:px-8'"
    >
        <template #actions>
            <Button
                type="button"
                variant="outline"
                :disabled="form.processing"
                @click="saveTemplateOpen = true"
            >
                {{ t('tasks.form.saveTemplate') }}
            </Button>
            <Button
                type="button"
                :disabled="form.processing"
                @click="submit(false)"
            >
                {{
                    form.processing
                        ? t('tasks.form.saving')
                        : t('tasks.form.saveTask')
                }}
            </Button>
        </template>

        <div class="grid grid-cols-12 items-start gap-6">
            <div class="col-span-12 flex flex-col gap-6 lg:col-span-8">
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
                    class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2 class="font-title text-title-md text-foreground">
                            {{ t('tasks.form.basicTitle') }}
                        </h2>
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('tasks.form.basicHint') }}
                        </span>
                    </div>

                    <div class="grid gap-3">
                        <span class="font-label text-label-md text-foreground">
                            {{ t('tasks.form.kindLabel') }}
                        </span>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button
                                v-for="kind in kindOptions"
                                :key="kind"
                                type="button"
                                class="flex flex-col gap-0.5 rounded-md border px-3 py-2 text-left transition-colors"
                                :class="
                                    form.kind === kind
                                        ? 'border-primary bg-secondary text-foreground'
                                        : 'border-border bg-background text-muted-foreground hover:bg-secondary/40'
                                "
                                :aria-pressed="form.kind === kind"
                                @click="setKind(kind)"
                            >
                                <span class="font-label text-label-md">
                                    {{ taskKindLabel(t, kind) }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <fieldset v-if="form.kind === 'routine'" class="grid gap-2">
                        <legend
                            class="font-label text-label-md text-foreground"
                        >
                            {{ t('tasks.form.routineModeLabel') }}
                        </legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label
                                class="flex cursor-pointer items-start gap-2 rounded-md border p-3"
                                :class="
                                    form.routine_mode === 'scheduled'
                                        ? 'border-primary bg-secondary/40'
                                        : 'border-border bg-background'
                                "
                            >
                                <input
                                    v-model="form.routine_mode"
                                    type="radio"
                                    value="scheduled"
                                    class="mt-1 accent-primary"
                                />
                                <span class="flex flex-col">
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ t('tasks.routineModes.scheduled') }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.form.routineModeScheduledDesc',
                                            )
                                        }}
                                    </span>
                                </span>
                            </label>
                            <label
                                class="flex cursor-pointer items-start gap-2 rounded-md border p-3"
                                :class="
                                    form.routine_mode === 'on_demand'
                                        ? 'border-primary bg-secondary/40'
                                        : 'border-border bg-background'
                                "
                            >
                                <input
                                    v-model="form.routine_mode"
                                    type="radio"
                                    value="on_demand"
                                    class="mt-1 accent-primary"
                                />
                                <span class="flex flex-col">
                                    <span
                                        class="font-label text-label-md text-foreground"
                                    >
                                        {{ t('tasks.routineModes.on_demand') }}
                                    </span>
                                    <span
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.form.routineModeOnDemandDesc',
                                            )
                                        }}
                                    </span>
                                </span>
                            </label>
                        </div>
                    </fieldset>

                    <div class="grid gap-1.5">
                        <Label for="task-title">
                            {{ t('tasks.form.nameLabel') }} *
                        </Label>
                        <Input
                            id="task-title"
                            v-model="form.title"
                            maxlength="255"
                            :placeholder="t('tasks.form.namePlaceholder')"
                            :aria-invalid="
                                Boolean(errorsMap.title) || undefined
                            "
                            @blur="form.validate('title')"
                        />
                        <InputError :message="errorsMap.title" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="task-description">
                            {{ t('tasks.form.descriptionLabel') }}
                        </Label>
                        <Textarea
                            id="task-description"
                            v-model="form.description"
                            rows="3"
                            maxlength="5000"
                            :placeholder="
                                t('tasks.form.descriptionPlaceholder')
                            "
                        />
                        <InputError :message="errorsMap.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label for="task-category">
                                {{ t('tasks.form.categoryLabel') }}
                            </Label>
                            <Select
                                :model-value="form.category || '__none__'"
                                @update:model-value="
                                    (value) =>
                                        (form.category =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value as TaskCategory))
                                "
                            >
                                <SelectTrigger
                                    id="task-category"
                                    :aria-invalid="
                                        Boolean(errorsMap.category) || undefined
                                    "
                                >
                                    <SelectValue
                                        :placeholder="
                                            t('tasks.form.categoryPlaceholder')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{
                                            t('tasks.form.categoryPlaceholder')
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="option in categoryOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errorsMap.category" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="task-priority">
                                {{ t('tasks.form.priorityLabel') }}
                            </Label>
                            <Select v-model="form.priority">
                                <SelectTrigger id="task-priority">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in priorityOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errorsMap.priority" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="task-due-date">
                                {{ t('tasks.form.dueDateLabel') }}
                            </Label>
                            <DatePicker
                                id="task-due-date"
                                v-model="form.due_date"
                            />
                            <InputError :message="errorsMap.due_date" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="task-due-time">
                                {{ t('tasks.form.timeLabel') }}
                            </Label>
                            <Input
                                id="task-due-time"
                                v-model="form.due_time"
                                type="time"
                            />
                            <InputError :message="errorsMap.due_time" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="task-assignee">
                                {{ t('tasks.form.assigneeLabel') }}
                            </Label>
                            <Select
                                :model-value="
                                    form.assigned_member_id || '__none__'
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.assigned_member_id =
                                            String(value) === '__none__'
                                                ? ''
                                                : String(value))
                                "
                            >
                                <SelectTrigger id="task-assignee">
                                    <SelectValue
                                        :placeholder="
                                            t('tasks.form.assigneePlaceholder')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__none__">
                                        {{ t('tasks.form.noAssignee') }}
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
                                :message="errorsMap.assigned_member_id"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="task-state">
                                {{ t('tasks.form.stateLabel') }}
                            </Label>
                            <Select v-model="form.state">
                                <SelectTrigger id="task-state">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in stateOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errorsMap.state" />
                        </div>
                    </div>
                </section>

                <section class="flex flex-col gap-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('tasks.form.additionalTitle') }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('tasks.form.additionalHint') }}
                            </p>
                        </div>
                        <Badge variant="secondary">
                            {{
                                t('tasks.form.activeBlocks', {
                                    count: activeBlockCount,
                                })
                            }}
                        </Badge>
                    </div>

                    <div
                        v-if="suggestion"
                        class="flex flex-col gap-2 rounded-lg border border-primary/30 bg-primary/5 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="font-body text-body-sm text-foreground">
                            <span class="font-label text-label-md">
                                {{
                                    t('tasks.form.suggestedFor', {
                                        category: suggestedCategoryLabel,
                                    })
                                }}
                            </span>
                            : {{ suggestion.text }}.
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="shrink-0"
                            @click="activateSuggested"
                        >
                            {{ t('tasks.form.activateSuggested') }}
                        </Button>
                    </div>

                    <TaskFormBlock
                        :open="openBlocks.rec"
                        :active="activeBlocks.rec"
                        :configured="isConfigured('rec')"
                        :title="t('tasks.form.blocks.rec.title')"
                        :description="t('tasks.form.blocks.rec.description')"
                        :count-label="blockCountLabel('rec')"
                        @update:open="(value) => setBlockOpen('rec', value)"
                        @activate="activateBlock('rec')"
                    >
                        <TaskRecurrenceFields
                            v-model="form.recurrence"
                            :errors="errorsMap"
                        />
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.rot"
                        :active="activeBlocks.rot"
                        :configured="isConfigured('rot')"
                        :title="t('tasks.form.blocks.rot.title')"
                        :description="t('tasks.form.blocks.rot.description')"
                        :count-label="blockCountLabel('rot')"
                        @update:open="(value) => setBlockOpen('rot', value)"
                        @activate="activateBlock('rot')"
                    >
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.form.rotation.description') }}
                        </p>
                        <ol
                            v-if="rotationMembers.length > 0"
                            class="grid gap-2"
                        >
                            <li
                                v-for="(member, index) in rotationMembers"
                                :key="member.id"
                                class="flex items-center justify-between gap-2 rounded-md border border-border bg-background px-3 py-2"
                            >
                                <span
                                    class="font-body text-body-sm text-foreground"
                                >
                                    {{ index + 1 }}. {{ member.name }}
                                </span>
                                <div class="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :disabled="index === 0"
                                        :aria-label="
                                            t('tasks.form.rotation.moveUp')
                                        "
                                        @click="moveRotationMember(index, -1)"
                                    >
                                        <ArrowUp aria-hidden="true" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :disabled="
                                            index === rotationMembers.length - 1
                                        "
                                        :aria-label="
                                            t('tasks.form.rotation.moveDown')
                                        "
                                        @click="moveRotationMember(index, 1)"
                                    >
                                        <ArrowDown aria-hidden="true" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('tasks.form.rotation.remove')
                                        "
                                        @click="removeRotationMember(index)"
                                    >
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                </div>
                            </li>
                        </ol>
                        <p
                            v-else
                            class="rounded-md border border-dashed border-border px-3 py-3 text-center font-body text-body-sm text-muted-foreground"
                        >
                            {{ t('tasks.form.rotation.empty') }}
                        </p>
                        <div
                            v-if="availableRotationMembers.length > 0"
                            class="flex max-w-sm flex-col gap-1.5"
                        >
                            <Select
                                :model-value="rotationMemberToAdd || undefined"
                                @update:model-value="addRotationMember"
                            >
                                <SelectTrigger>
                                    <SelectValue
                                        :placeholder="
                                            t('tasks.form.rotation.placeholder')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="member in availableRotationMembers"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ memberName(member) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <InputError :message="errorsMap.rotation" />
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.chk"
                        :active="activeBlocks.chk"
                        :configured="isConfigured('chk')"
                        :title="t('tasks.form.blocks.chk.title')"
                        :description="t('tasks.form.blocks.chk.description')"
                        :count-label="blockCountLabel('chk')"
                        @update:open="(value) => setBlockOpen('chk', value)"
                        @activate="activateBlock('chk')"
                    >
                        <TaskChecklistBuilder
                            v-model:steps="form.checklist_steps"
                            v-model:execution-mode="form.execution_mode"
                            :members="options.members"
                            :errors="errorsMap"
                        />
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.eq"
                        :active="activeBlocks.eq"
                        :configured="isConfigured('eq')"
                        :title="t('tasks.form.blocks.eq.title')"
                        :description="t('tasks.form.blocks.eq.description')"
                        :count-label="blockCountLabel('eq')"
                        @update:open="(value) => setBlockOpen('eq', value)"
                        @activate="activateBlock('eq')"
                    >
                        <div class="grid gap-4">
                            <div class="grid gap-1.5">
                                <Label>
                                    {{ t('tasks.form.equipment.itemLabel') }}
                                </Label>
                                <TaskInventoryItemPicker
                                    :model-value="
                                        form.inventory_item_id || null
                                    "
                                    :items="options.inventory_items"
                                    @update:model-value="
                                        (value) =>
                                            (form.inventory_item_id =
                                                value ?? '')
                                    "
                                />
                                <InputError
                                    :message="errorsMap.inventory_item_id"
                                />
                            </div>

                            <div class="grid gap-1.5">
                                <Label>
                                    {{
                                        t('tasks.form.equipment.locationLabel')
                                    }}
                                </Label>
                                <div
                                    v-if="form.location_id"
                                    class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                                >
                                    <span
                                        class="flex min-w-0 items-center gap-2"
                                    >
                                        <MapPin
                                            class="size-4 shrink-0 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <span
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            {{ selectedLocationLabel }}
                                        </span>
                                    </span>
                                    <div
                                        class="flex shrink-0 items-center gap-1"
                                    >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            @click="openLocationPicker"
                                        >
                                            {{
                                                t('tasks.form.equipment.choose')
                                            }}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            :aria-label="
                                                t('tasks.form.equipment.clear')
                                            "
                                            @click="clearLocation"
                                        >
                                            <X aria-hidden="true" />
                                        </Button>
                                    </div>
                                </div>
                                <div v-else>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openLocationPicker"
                                    >
                                        <MapPin aria-hidden="true" />
                                        {{ t('tasks.form.equipment.choose') }}
                                    </Button>
                                </div>
                                <InputError :message="errorsMap.location_id" />
                            </div>
                        </div>
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.maint"
                        :active="activeBlocks.maint"
                        :configured="isConfigured('maint')"
                        :title="t('tasks.form.blocks.maint.title')"
                        :description="t('tasks.form.blocks.maint.description')"
                        :count-label="blockCountLabel('maint')"
                        @update:open="(value) => setBlockOpen('maint', value)"
                        @activate="activateBlock('maint')"
                    >
                        <div class="grid gap-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="task-maintenance-type">
                                        {{
                                            t(
                                                'tasks.form.maintenance.typeLabel',
                                            )
                                        }}
                                    </Label>
                                    <Select
                                        :model-value="
                                            form.maintenance_type || '__none__'
                                        "
                                        @update:model-value="
                                            (value) =>
                                                (form.maintenance_type =
                                                    String(value) === '__none__'
                                                        ? ''
                                                        : String(value))
                                        "
                                    >
                                        <SelectTrigger
                                            id="task-maintenance-type"
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    t(
                                                        'tasks.form.maintenance.typePlaceholder',
                                                    )
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__none__">
                                                {{
                                                    t(
                                                        'tasks.form.maintenance.typePlaceholder',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem
                                                v-for="option in maintenanceTypeOptions"
                                                :key="option.value"
                                                :value="option.value"
                                            >
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        :message="errorsMap.maintenance_type"
                                    />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="task-estimated-minutes">
                                        {{
                                            t(
                                                'tasks.form.maintenance.estimatedTime',
                                            )
                                        }}
                                    </Label>
                                    <Input
                                        id="task-estimated-minutes"
                                        :model-value="
                                            numberInputValue(
                                                form.estimated_minutes,
                                            )
                                        "
                                        type="number"
                                        min="1"
                                        step="1"
                                        @update:model-value="
                                            (value) =>
                                                (form.estimated_minutes =
                                                    numberInputValue(value))
                                        "
                                    />
                                    <InputError
                                        :message="errorsMap.estimated_minutes"
                                    />
                                </div>
                            </div>

                            <div class="grid gap-1.5">
                                <Label>
                                    {{
                                        t(
                                            'tasks.form.maintenance.incidentLabel',
                                        )
                                    }}
                                </Label>
                                <div
                                    v-if="selectedIncident"
                                    class="flex items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-label text-label-md text-foreground"
                                        >
                                            #INC-{{ selectedIncident.number }} ·
                                            {{ selectedIncident.title }}
                                        </p>
                                        <p
                                            v-if="selectedIncident.severity"
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                incidentSeverityLabel(
                                                    t,
                                                    selectedIncident.severity,
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t(
                                                'tasks.form.maintenance.incidentRemove',
                                            )
                                        "
                                        @click="form.incident_id = ''"
                                    >
                                        <X aria-hidden="true" />
                                    </Button>
                                </div>
                                <div v-else class="flex flex-col gap-2">
                                    <div class="relative">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            v-model="incidentQuery"
                                            type="search"
                                            class="pl-9"
                                            :placeholder="
                                                t(
                                                    'tasks.form.maintenance.incidentPlaceholder',
                                                )
                                            "
                                        />
                                    </div>
                                    <div
                                        class="max-h-40 overflow-y-auto rounded-md border border-border"
                                    >
                                        <p
                                            v-if="
                                                filteredIncidents.length === 0
                                            "
                                            class="px-3 py-3 text-center font-body text-body-sm text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'tasks.form.maintenance.incidentEmpty',
                                                )
                                            }}
                                        </p>
                                        <div
                                            v-else
                                            class="divide-y divide-border"
                                        >
                                            <button
                                                v-for="incident in filteredIncidents"
                                                :key="incident.id"
                                                type="button"
                                                class="flex w-full flex-col gap-0.5 px-3 py-2 text-left transition-colors hover:bg-secondary/50"
                                                @click="
                                                    form.incident_id =
                                                        incident.id
                                                "
                                            >
                                                <span
                                                    class="font-label text-label-md text-foreground"
                                                >
                                                    #INC-{{ incident.number }} ·
                                                    {{ incident.title }}
                                                </span>
                                                <span
                                                    class="font-caption text-caption text-muted-foreground"
                                                >
                                                    {{
                                                        incidentSeverityLabel(
                                                            t,
                                                            incident.severity,
                                                        )
                                                    }}
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <InputError :message="errorsMap.incident_id" />
                            </div>

                            <fieldset
                                class="grid gap-3 rounded-md border border-border bg-background p-3"
                            >
                                <legend
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        t(
                                            'tasks.form.maintenance.measurementTitle',
                                        )
                                    }}
                                </legend>
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div class="grid gap-1.5">
                                        <Label for="expected-measurement-label">
                                            {{
                                                t(
                                                    'tasks.form.maintenance.measurementLabel',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="expected-measurement-label"
                                            v-model="
                                                form.expected_measurement_label
                                            "
                                            maxlength="255"
                                            :placeholder="
                                                t(
                                                    'tasks.form.maintenance.measurementLabelPlaceholder',
                                                )
                                            "
                                        />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="expected-measurement-value">
                                            {{
                                                t(
                                                    'tasks.form.maintenance.measurementValue',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="expected-measurement-value"
                                            v-model="
                                                form.expected_measurement_value
                                            "
                                            maxlength="255"
                                            :placeholder="
                                                t(
                                                    'tasks.form.maintenance.measurementValuePlaceholder',
                                                )
                                            "
                                        />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="expected-measurement-unit">
                                            {{
                                                t(
                                                    'tasks.form.maintenance.measurementUnit',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="expected-measurement-unit"
                                            v-model="
                                                form.expected_measurement_unit
                                            "
                                            maxlength="50"
                                            :placeholder="
                                                t(
                                                    'tasks.form.maintenance.measurementUnitPlaceholder',
                                                )
                                            "
                                        />
                                    </div>
                                </div>
                                <label
                                    class="flex items-center gap-2 font-body text-body-sm"
                                >
                                    <input
                                        v-model="form.measurement_mandatory"
                                        type="checkbox"
                                        class="size-4 accent-primary"
                                    />
                                    <span>
                                        {{
                                            t(
                                                'tasks.form.maintenance.measurementMandatory',
                                            )
                                        }}
                                    </span>
                                </label>
                            </fieldset>
                        </div>
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.mat"
                        :active="activeBlocks.mat"
                        :configured="isConfigured('mat')"
                        :title="t('tasks.form.blocks.mat.title')"
                        :description="t('tasks.form.blocks.mat.description')"
                        :count-label="blockCountLabel('mat')"
                        @update:open="(value) => setBlockOpen('mat', value)"
                        @activate="activateBlock('mat')"
                    >
                        <TaskMaterialsBuilder
                            v-model="form.materials"
                            :items="options.inventory_items"
                            :locations="options.locations"
                            :household-id="household.id"
                            :errors="errorsMap"
                        />
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.pro"
                        :active="activeBlocks.pro"
                        :configured="isConfigured('pro')"
                        :title="t('tasks.form.blocks.pro.title')"
                        :description="t('tasks.form.blocks.pro.description')"
                        :count-label="blockCountLabel('pro')"
                        @update:open="(value) => setBlockOpen('pro', value)"
                        @activate="activateBlock('pro')"
                    >
                        <div class="grid gap-4">
                            <div class="grid gap-1.5">
                                <Label>
                                    {{
                                        t(
                                            'tasks.form.professional.selectedLabel',
                                        )
                                    }}
                                </Label>
                                <TaskContactPicker
                                    :model-value="
                                        form.professional_contact_id || null
                                    "
                                    :contacts="options.contacts"
                                    :new-contact="form.new_professional_contact"
                                    :errors="errorsMap"
                                    @update:model-value="
                                        (value) =>
                                            (form.professional_contact_id =
                                                value ?? '')
                                    "
                                    @update:new-contact="
                                        (value) =>
                                            (form.new_professional_contact =
                                                value)
                                    "
                                />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="task-appointment-date">
                                        {{
                                            t(
                                                'tasks.form.professional.appointmentDate',
                                            )
                                        }}
                                    </Label>
                                    <DatePicker
                                        id="task-appointment-date"
                                        v-model="form.appointment_date"
                                    />
                                    <InputError
                                        :message="errorsMap.appointment_at"
                                    />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="task-appointment-time">
                                        {{
                                            t(
                                                'tasks.form.professional.appointmentTime',
                                            )
                                        }}
                                    </Label>
                                    <Input
                                        id="task-appointment-time"
                                        v-model="form.appointment_time"
                                        type="time"
                                    />
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'tasks.form.professional.appointmentHint',
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.eco"
                        :active="activeBlocks.eco"
                        :configured="isConfigured('eco')"
                        :title="t('tasks.form.blocks.eco.title')"
                        :description="t('tasks.form.blocks.eco.description')"
                        :count-label="blockCountLabel('eco')"
                        @update:open="(value) => setBlockOpen('eco', value)"
                        @activate="activateBlock('eco')"
                    >
                        <div class="grid gap-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="task-budget">
                                        {{
                                            t('tasks.form.economy.budgetLabel')
                                        }}
                                    </Label>
                                    <Input
                                        id="task-budget"
                                        :model-value="
                                            numberInputValue(form.budget)
                                        "
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :placeholder="
                                            t(
                                                'tasks.form.economy.budgetPlaceholder',
                                            )
                                        "
                                        @update:model-value="
                                            (value) =>
                                                (form.budget =
                                                    numberInputValue(value))
                                        "
                                    />
                                    <InputError
                                        :message="errorsMap.budget_minor"
                                    />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="task-material-cost">
                                        {{
                                            t(
                                                'tasks.form.economy.materialCostLabel',
                                            )
                                        }}
                                    </Label>
                                    <Input
                                        id="task-material-cost"
                                        :model-value="
                                            numberInputValue(form.material_cost)
                                        "
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        :placeholder="
                                            t(
                                                'tasks.form.economy.materialCostPlaceholder',
                                            )
                                        "
                                        @update:model-value="
                                            (value) =>
                                                (form.material_cost =
                                                    numberInputValue(value))
                                        "
                                    />
                                    <InputError
                                        :message="errorsMap.material_cost_minor"
                                    />
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <Label>
                                    {{ t('tasks.form.economy.linkedLabel') }}
                                </Label>
                                <EconomicLinkPicker
                                    :model-value="form.economy_link"
                                    :transactions="economicTransactions"
                                    :errors="errorsMap"
                                    @update:model-value="setEconomicLink"
                                />
                                <div
                                    v-if="
                                        selectedEconomicTransaction &&
                                        economicTransactionLink
                                    "
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-secondary/30 px-3 py-2"
                                >
                                    <span
                                        class="min-w-0 truncate font-caption text-caption text-muted-foreground"
                                    >
                                        {{ selectedEconomicTransaction.title }}
                                    </span>
                                    <Button
                                        as-child
                                        variant="outline"
                                        size="xs"
                                    >
                                        <a
                                            :href="economicTransactionLink"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <ExternalLink aria-hidden="true" />
                                            {{
                                                t(
                                                    'tasks.detail.maintenance.viewExpense',
                                                )
                                            }}
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.docs"
                        :active="activeBlocks.docs"
                        :configured="isConfigured('docs')"
                        :title="t('tasks.form.blocks.docs.title')"
                        :description="t('tasks.form.blocks.docs.description')"
                        :count-label="blockCountLabel('docs')"
                        @update:open="(value) => setBlockOpen('docs', value)"
                        @activate="activateBlock('docs')"
                    >
                        <TaskDocumentsField
                            v-model:uploads="pendingDocuments"
                            v-model:linked="linkedDocuments"
                            :household-id="household.id"
                            :existing="existingDocuments"
                            :candidates="documentCandidates"
                            :errors="errorsMap"
                            @remove-existing="removeExistingDocument"
                        />
                    </TaskFormBlock>

                    <TaskFormBlock
                        :open="openBlocks.rem"
                        :active="activeBlocks.rem"
                        :configured="isConfigured('rem')"
                        :title="t('tasks.form.blocks.rem.title')"
                        :description="t('tasks.form.blocks.rem.description')"
                        :count-label="blockCountLabel('rem')"
                        @update:open="(value) => setBlockOpen('rem', value)"
                        @activate="activateBlock('rem')"
                    >
                        <TaskRemindersBuilder
                            v-model="form.reminder_rules"
                            :members="options.members"
                            :errors="errorsMap"
                        />
                    </TaskFormBlock>
                </section>
            </div>

            <aside class="col-span-12 lg:col-span-4">
                <div class="flex flex-col gap-4 lg:sticky lg:top-6">
                    <section
                        class="flex flex-col gap-3 rounded-lg border border-border bg-card p-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="font-title text-title-md text-foreground"
                            >
                                {{ t('tasks.form.summary.title') }}
                            </h2>
                            <Badge variant="secondary">
                                {{ taskStateLabel(t, form.state) }}
                            </Badge>
                        </div>
                        <dl class="flex flex-col gap-2">
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.type') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ summaryKind }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.name') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        form.title.trim() ||
                                        t('tasks.form.summary.emptyValue')
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.category') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        form.category
                                            ? taskCategoryLabel(
                                                  t,
                                                  form.category,
                                              )
                                            : t('tasks.form.summary.emptyValue')
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.priority') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ taskPriorityLabel(t, form.priority) }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.dateTime') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        summaryDateTime ||
                                        t('tasks.form.summary.emptyValue')
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.assignee') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ summaryAssignee }}
                                </dd>
                            </div>
                            <div
                                class="flex items-start justify-between gap-3 border-b border-border pb-2"
                            >
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.duration') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{ summaryDuration }}
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt
                                    class="font-caption text-caption text-muted-foreground"
                                >
                                    {{ t('tasks.form.summary.blocks') }}
                                </dt>
                                <dd
                                    class="text-right font-label text-label-md text-foreground"
                                >
                                    {{
                                        t('tasks.form.summary.blocksValue', {
                                            count: activeBlockCount,
                                        })
                                    }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section
                        class="flex flex-col gap-1.5 rounded-lg border border-border bg-secondary/30 p-4"
                    >
                        <div class="flex items-center gap-2">
                            <AlertCircle
                                class="size-4 text-primary"
                                aria-hidden="true"
                            />
                            <h3
                                class="font-label text-label-md text-foreground"
                            >
                                {{ t('tasks.form.summary.noteTitle') }}
                            </h3>
                        </div>
                        <p class="font-body text-body-sm text-muted-foreground">
                            {{ t('tasks.form.summary.note') }}
                        </p>
                    </section>
                </div>
            </aside>
        </div>

        <TaskLocationPicker
            v-model:open="locationPickerOpen"
            :locations="options.locations"
            :model-value="form.location_id || null"
            @update:model-value="(value) => (form.location_id = value ?? '')"
        />

        <TaskSaveTemplateModal
            v-model:open="saveTemplateOpen"
            :default-name="form.title"
            :processing="form.processing"
            @confirm="confirmSaveTemplate"
        />
    </TasksSubpageHeader>
</template>
