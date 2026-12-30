import type {
    InventoryDocument,
    InventoryEconomicTransaction,
    InventoryLinkableDocument,
} from './inventory';
import type { PaginationMeta } from './pagination';

export type TaskKind = 'task' | 'routine' | 'maintenance';
export type TaskRoutineMode = 'scheduled' | 'on_demand';
export type TaskCategory =
    | 'cleaning'
    | 'organization'
    | 'garden'
    | 'pets'
    | 'maintenance'
    | 'repairs'
    | 'administration';
export type TaskPriority = 'low' | 'normal' | 'high';
export type TaskState =
    | 'pending'
    | 'in_progress'
    | 'waiting'
    | 'completed'
    | 'cancelled'
    | 'archived';
export type TaskExecutionMode = 'sequential' | 'independent';
export type TaskRecurrenceMode = 'fixed_calendar' | 'after_completion';
export type TaskRecurrenceFrequency = 'daily' | 'weekly' | 'monthly' | 'yearly';
export type TaskMaintenanceType =
    | 'preventive'
    | 'corrective'
    | 'technical_review'
    | 'installation_improvement';
export type TaskOccurrenceStatus =
    | 'pending'
    | 'in_progress'
    | 'paused'
    | 'completed'
    | 'skipped'
    | 'cancelled';
export type TaskResult = 'correct' | 'with_incidents' | 'incorrect';
export type TaskRescheduleScope = 'single' | 'future';
export type IncidentSeverity = 'low' | 'medium' | 'high' | 'critical';
export type IncidentOperationalStatus =
    'working' | 'partial' | 'out_of_service';
export type IncidentStatus = 'open' | 'resolved';

export type TasksTabKey =
    | 'hub'
    | 'calendar'
    | 'routines'
    | 'maintenance'
    | 'family'
    | 'history'
    | 'templates';

export interface TasksHousehold {
    id: string;
    name: string;
    enabled_modules?: string[];
}

export interface TaskBreadcrumb {
    title: string;
    href: string | null;
}

export interface TasksPermissions {
    read: boolean;
    write: boolean;
    admin: boolean;
}

export interface TasksCan {
    read: boolean;
    write: boolean;
    manage: boolean;
}

export interface TaskMemberUser {
    id: string | null;
    name: string | null;
    email: string | null;
}

export interface TaskMember {
    id: string;
    access_profile?: string;
    module_access?: Record<string, string>;
    is_customized?: boolean;
    role?: string;
    joined_at?: string | null;
    user: TaskMemberUser;
    contact?: {
        display_name?: string | null;
        avatar_url?: string | null;
        email?: string | null;
        phone?: string | null;
    } | null;
}

export interface TaskMemberOption {
    id: string;
    name: string | null;
}

export interface TaskNamedRef {
    id: string;
    name?: string | null;
    [key: string]: unknown;
}

export interface TaskInventoryRef {
    id: string;
    name: string;
    code?: string | null;
    serial_number?: string | null;
    unit?: string;
    stock?: number;
}

export interface TaskLocationRef {
    id: string;
    name: string;
    type?: string;
    breadcrumb_names?: string[];
}

export interface TaskContactRef {
    id: string;
    name: string;
    type?: string | null;
}

export interface TaskIncidentRef {
    id: string;
    number: string;
    title: string;
    status?: IncidentStatus;
    severity?: IncidentSeverity;
    operational_status?: IncidentOperationalStatus;
}

export interface TaskEconomicRef {
    id: string;
    title: string;
    amount_minor: number;
    currency: string;
}

export interface TaskChecklistStep {
    id: string;
    title: string;
    instructions?: string | null;
    assigned_member_id?: string | null;
    estimated_minutes?: number | null;
    is_required?: boolean;
    position?: number;
    completed_at?: string | null;
    completed_by_member_id?: string | null;
}

export interface TaskMaterial {
    id?: string;
    inventory_item_id?: string | null;
    name: string;
    quantity: number;
    unit?: string | null;
    cost_minor?: number | null;
    currency?: string | null;
    position?: number;
    available?: boolean;
    stock?: number;
    stock_status?: string;
    stock_discounted_at?: string | null;
}

export interface TaskRotationMember {
    id: string;
    household_member_id: string;
    member_name?: string | null;
    position?: number;
}

export interface TaskRotation {
    id: string;
    next_member_id?: string | null;
    member_ids: string[];
    members: TaskRotationMember[];
}

export interface TaskDocument {
    id: string;
    task_id?: string;
    occurrence_id?: string | null;
    kind: string;
    title: string | null;
    mime?: string | null;
    size?: number | null;
    path?: string | null;
    linked_document_type?: string | null;
    linked_document_id?: string | null;
    uploaded_by_member_id?: string | null;
    uploaded_by_name?: string | null;
    file_url?: string | null;
    created_at?: string | null;
}

export interface TaskProgressMember {
    member_id: string | null;
    member_name: string | null;
    total: number;
    completed: number;
    percent: number;
}

export interface TaskProgressStep {
    id: string;
    title: string;
    instructions?: string | null;
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    estimated_minutes?: number | null;
    is_required?: boolean;
    position?: number;
    completed_at?: string | null;
    completed_by_member_id?: string | null;
    completed: boolean;
}

export interface TaskProgress {
    occurrence_id: string | null;
    occurrence_status: TaskOccurrenceStatus | null;
    total: number;
    completed: number;
    remaining: number;
    percent: number;
    remaining_minutes: number;
    members: TaskProgressMember[];
    groups: {
        pending: TaskProgressStep[];
        in_progress: TaskProgressStep[];
        completed: TaskProgressStep[];
    };
}

export interface TaskOccurrencePhoto {
    id: string;
    path?: string | null;
    mime?: string | null;
    size?: number | null;
    original_filename?: string | null;
    sort_order?: number;
    url?: string | null;
    created_at?: string | null;
}

export interface TaskOccurrenceRecord {
    id: string;
    occurrence_id?: string;
    household_id?: string;
    task_id: string;
    title?: string | null;
    task?: Partial<TaskRecord> | null;
    due_date: string;
    due_time?: string | null;
    original_due_date?: string | null;
    original_due_time?: string | null;
    status: TaskOccurrenceStatus;
    reschedule_scope?: TaskRescheduleScope | null;
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    started_at?: string | null;
    paused_at?: string | null;
    completed_at?: string | null;
    completed_by_member_id?: string | null;
    completed_by_name?: string | null;
    real_duration_minutes?: number | null;
    result?: TaskResult | null;
    final_equipment_status?: string | null;
    measurements?: Record<string, string> | null;
    notes?: string | null;
    real_cost_minor?: number | null;
    currency?: string | null;
    paid_by_member_id?: string | null;
    paid_by_name?: string | null;
    economic_transaction_id?: string | null;
    economic_transaction?: TaskEconomicRef | null;
    occurrence_steps?: Array<Record<string, unknown>> | null;
    materials?: TaskMaterial[] | null;
    photos?: TaskOccurrencePhoto[] | null;
    links?: {
        task?: string | null;
        execution?: string | null;
        history?: string | null;
    };
}

export interface TaskRecord {
    id: string;
    household_id?: string;
    kind: TaskKind;
    routine_mode?: TaskRoutineMode | null;
    title: string;
    description?: string | null;
    category?: TaskCategory | null;
    priority: TaskPriority;
    state: TaskState;
    due_date?: string | null;
    due_time?: string | null;
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    assigned_member?: TaskMemberOption | null;
    estimated_minutes?: number | null;
    execution_mode?: TaskExecutionMode;
    recurrence_mode?: TaskRecurrenceMode | null;
    recurrence_frequency?: TaskRecurrenceFrequency | null;
    recurrence_interval?: number | null;
    recurrence_starts_at?: string | null;
    recurrence_weekdays?: number[];
    recurrence_ends_at?: string | null;
    recurrence_next_at?: string | null;
    recurrence?: {
        mode?: TaskRecurrenceMode | null;
        frequency?: TaskRecurrenceFrequency | null;
        interval?: number | null;
        starts_at?: string | null;
        weekdays?: number[];
        ends_at?: string | null;
    };
    inventory_item_id?: string | null;
    inventory_item?: TaskInventoryRef | null;
    location_id?: string | null;
    location?: TaskLocationRef | null;
    maintenance_type?: TaskMaintenanceType | null;
    expected_measurement_label?: string | null;
    expected_measurement_value?: string | null;
    expected_measurement_unit?: string | null;
    measurement_mandatory?: boolean;
    incident_id?: string | null;
    incident?: TaskIncidentRef | null;
    incidents?: TaskIncidentRef[] | null;
    professional_contact_id?: string | null;
    professional_contact?: TaskContactRef | null;
    appointment_at?: string | null;
    budget_minor?: number | null;
    material_cost_minor?: number | null;
    currency?: string | null;
    economic_transaction_id?: string | null;
    economic_transaction?: TaskEconomicRef | null;
    template_id?: string | null;
    paused_at?: string | null;
    archived_at?: string | null;
    completed_at?: string | null;
    created_by_member_id?: string | null;
    checklist_steps?: TaskChecklistStep[] | null;
    materials?: TaskMaterial[] | null;
    rotation?: TaskRotation | null;
    documents?: TaskDocument[] | null;
    reminder_rules?: TaskReminderRule[] | null;
    occurrences?: TaskOccurrenceRecord[] | null;
    comments?: TaskComment[] | null;
    progress?: TaskProgress | null;
    links?: {
        self?: string | null;
        edit?: string | null;
        execution?: string | null;
        finalize?: string | null;
        routines?: string | null;
    };
    created_at?: string | null;
    updated_at?: string | null;
}

export interface TaskComment {
    id: string;
    parent_id?: string | null;
    body: string;
    author_member_id?: string | null;
    author_name?: string | null;
    created_at?: string | null;
    replies?: TaskComment[];
}

export interface TaskHubItem {
    id: string;
    occurrence_id: string;
    task_id: string;
    title: string;
    description?: string | null;
    kind: TaskKind;
    category?: TaskCategory | null;
    priority: TaskPriority;
    due_date: string;
    due_time?: string | null;
    status: TaskOccurrenceStatus;
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    recurrence: boolean;
    recurrence_frequency?: TaskRecurrenceFrequency | null;
    missing_consumable: boolean;
    is_routine: boolean;
    rotation: boolean;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    estimated_minutes?: number | null;
    progress?: TaskProgress | null;
}

export interface TaskHubKpis {
    today: number;
    pending: number;
    overdue: number;
    completed: number;
    upcoming_maintenance: number;
}

export interface TaskHubRightRail {
    routine_in_progress: TaskHubItem | null;
    next_maintenance: TaskHubItem | null;
    open_incidents: number;
    out_of_service_incidents: number;
}

export interface TaskHubData {
    today: string;
    kpis: TaskHubKpis;
    chip?: string;
    total: number;
    items: TaskHubItem[];
    groups: {
        overdue: TaskHubItem[];
        today: TaskHubItem[];
        upcoming: TaskHubItem[];
    };
    right_rail: TaskHubRightRail;
}

export interface TaskHubFilters {
    chip: string;
    search: string;
    category: string | null;
    assigned_member_id: string | null;
    view: string;
}

export interface TaskCalendarItem {
    id: string;
    occurrence_id: string;
    task_id: string;
    title: string;
    kind: TaskKind;
    category?: TaskCategory | null;
    priority: TaskPriority;
    due_date: string;
    due_time?: string | null;
    status: TaskOccurrenceStatus;
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    is_rotation: boolean;
    professional_contact_id?: string | null;
    professional_contact_name?: string | null;
    appointment_at?: string | null;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    location_id?: string | null;
}

export interface TaskCalendarData {
    start: string;
    end: string;
    items: TaskCalendarItem[];
    days: Record<string, TaskCalendarItem[]>;
}

export interface TaskCalendarFilters {
    type: string;
    category: string | null;
    assigned_member_id: string | null;
}

export interface TaskMaintenanceRow {
    occurrence_id: string;
    task_id: string;
    title: string;
    maintenance_type?: TaskMaintenanceType | null;
    due_date: string;
    due_time?: string | null;
    status: TaskOccurrenceStatus;
    badge: 'upcoming' | 'today' | 'overdue' | 'in_progress';
    assigned_member_id?: string | null;
    assigned_member_name?: string | null;
    professional_contact_id?: string | null;
    professional_contact_name?: string | null;
    estimated_minor?: number | null;
    currency?: string | null;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    location_id?: string | null;
}

export interface TaskIncidentSummary {
    id: string;
    number: string;
    title: string;
    severity: IncidentSeverity;
    operational_status: IncidentOperationalStatus;
    detected_on?: string;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    location_id?: string | null;
    location_name?: string | null;
}

export interface TaskMaintenanceKpis {
    upcoming: number;
    overdue: number;
    open_incidents: number;
    out_of_service: number;
    completed: number;
    annual_cost_minor: number;
}

export interface TaskFamilyPeriod {
    type: 'week' | 'month';
    start: string;
    end: string;
}

export interface TaskFamilyMemberCard {
    member_id: string;
    name: string | null;
    estimated_minutes: number;
    pending: number;
    completed: number;
    next_task: {
        task_id: string;
        occurrence_id: string;
        title: string;
        due_date: string;
        due_time?: string | null;
        due_at: string;
    } | null;
}

export interface TaskRotationTurn {
    slot: 'today' | 'tomorrow' | 'upcoming';
    date: string;
    member_id: string;
    member_name: string | null;
}

export interface TaskFamilyRotation {
    id: string;
    task_id: string;
    title: string;
    next_member_id?: string | null;
    member_ids: string[];
    turns: TaskRotationTurn[];
}

export interface TaskHistoryFilters {
    search: string;
    series: string | null;
    result: string | null;
    from: string | null;
    to: string | null;
    kind: string | null;
    per_page: number;
}

export interface TaskHistoryDetail {
    id: string;
    occurrence_id: string;
    task_id: string;
    title: string;
    description?: string | null;
    kind: TaskKind;
    category?: TaskCategory | null;
    status: TaskOccurrenceStatus;
    due_date: string;
    due_time?: string | null;
    completed_at?: string | null;
    completed_by_member_id?: string | null;
    completed_by_name?: string | null;
    real_duration_minutes?: number | null;
    result?: TaskResult | null;
    final_equipment_status?: string | null;
    measurements?: Record<string, string> | null;
    notes?: string | null;
    real_cost_minor?: number | null;
    currency?: string | null;
    paid_by_member_id?: string | null;
    economic_transaction_id?: string | null;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    location_id?: string | null;
    location_name?: string | null;
    materials: TaskMaterial[];
    photos: Array<{
        id: string;
        path: string;
        original_filename?: string | null;
    }>;
    documents: Array<{
        id: string;
        kind: string;
        title: string | null;
        path?: string | null;
        linked_document_type?: string | null;
        linked_document_id?: string | null;
    }>;
}

export interface TaskTemplateItem {
    id: string;
    template_id?: string;
    position: number;
    kind: TaskKind;
    title: string;
    description?: string | null;
    category?: TaskCategory | null;
    priority?: TaskPriority | null;
    maintenance_type?: TaskMaintenanceType | null;
    estimated_minutes?: number | null;
    inventory_item_id?: string | null;
    inventory_item_name?: string | null;
    location_id?: string | null;
    location_name?: string | null;
    professional_contact_id?: string | null;
    professional_contact_name?: string | null;
    steps?: string[];
    links?: {
        preview?: string | null;
        use?: string | null;
    };
}

export interface TaskTemplate {
    id: string;
    household_id: string;
    name: string;
    description?: string | null;
    category?: TaskCategory | null;
    suggested_frequency?: string | null;
    recurrence_frequency?: TaskRecurrenceFrequency | null;
    recurrence_interval?: number | null;
    created_by_member_id?: string | null;
    items_count: number;
    items: TaskTemplateItem[];
    links: {
        self?: string | null;
        edit?: string | null;
        preview?: string | null;
        use?: string | null;
    };
    created_at?: string | null;
    updated_at?: string | null;
}

export interface TaskTemplatePreviewItem {
    id: string;
    position: number;
    enabled: boolean;
    kind: TaskKind;
    title: string;
    description?: string | null;
    category?: TaskCategory | null;
    priority?: TaskPriority | null;
    maintenance_type?: TaskMaintenanceType | null;
    estimated_minutes?: number | null;
    inventory_item_id?: string | null;
    location_id?: string | null;
    professional_contact_id?: string | null;
    assigned_member_id?: string | null;
    steps?: string[];
}

export interface TaskTemplatePreview {
    template: {
        id: string;
        household_id: string;
        name: string;
        description?: string | null;
        category?: TaskCategory | null;
        suggested_frequency?: string | null;
        recurrence_frequency?: TaskRecurrenceFrequency | null;
        recurrence_interval?: number | null;
    };
    starts_at: string;
    recurrence_frequency?: TaskRecurrenceFrequency | null;
    recurrence_interval: number;
    items: TaskTemplatePreviewItem[];
    enabled_count: number;
}

export interface TaskSelectorOption {
    id: string;
    name: string;
    [key: string]: unknown;
}

export interface TaskFormOptions {
    members: TaskMember[];
    categories: TaskCategory[];
    category_suggestions: Record<string, { text: string; blocks: string[] }>;
    inventory_items: Array<{
        id: string;
        name: string;
        code?: string | null;
        unit: string;
        stock: number;
        available: boolean;
        stock_status: string;
        location_names: string[];
    }>;
    locations: Array<TaskLocationRef & { breadcrumb_names?: string[] }>;
    contacts: Array<{
        id: string;
        name: string;
        type?: string | null;
        email?: string | null;
        phone?: string | null;
    }>;
    open_incidents: TaskIncidentSummary[];
    templates: Array<{
        id: string;
        name: string;
        category?: TaskCategory | null;
    }>;
    linkable_documents?: InventoryLinkableDocument[];
    economic_transactions?: InventoryEconomicTransaction[];
}

export interface TaskReminderRule {
    id?: string | null;
    offset_minutes?: number | null;
    remind_at?: string | null;
    is_active?: boolean;
    recipient_member_ids: string[];
}

export interface TaskIncidentPhoto {
    id: string;
    path: string;
    mime?: string | null;
    size?: number | null;
    original_filename?: string | null;
    sort_order?: number;
    url: string;
}

export interface TaskIncidentStatusHistory {
    id: string;
    status?: IncidentStatus | null;
    operational_status?: IncidentOperationalStatus | null;
    note?: string | null;
    changed_by_member_id?: string | null;
    changed_by_name?: string | null;
    created_at?: string | null;
}

export interface TaskIncidentTask {
    id: string;
    title: string;
    kind: TaskKind;
    state: TaskState;
    priority: TaskPriority;
    maintenance_type?: TaskMaintenanceType | null;
    due_date?: string | null;
}

export interface IncidentRecord {
    id: string;
    household_id: string;
    number: string;
    display_number: string;
    title: string;
    description?: string | null;
    detected_on: string;
    severity: IncidentSeverity;
    operational_status: IncidentOperationalStatus;
    status: IncidentStatus;
    is_open: boolean;
    resolved_at?: string | null;
    resolved_by_member_id?: string | null;
    resolved_by_name?: string | null;
    resolution_notes?: string | null;
    created_by_member_id?: string | null;
    created_by_name?: string | null;
    cost_minor?: number | null;
    currency?: string | null;
    economic_transaction_id?: string | null;
    economic_transaction?: TaskEconomicRef | null;
    inventory_item_id?: string | null;
    inventory_item?: TaskInventoryRef | null;
    location_id?: string | null;
    location?: TaskLocationRef | null;
    photos: TaskIncidentPhoto[];
    status_history: TaskIncidentStatusHistory[];
    tasks?: TaskIncidentTask[] | null;
    comments?: TaskComment[] | null;
    links: {
        self?: string | null;
        edit?: string | null;
        resolve?: string | null;
    };
    created_at?: string | null;
    updated_at?: string | null;
}

export interface TaskPendingDocument {
    file: File;
    kind: string;
    title: string;
    previewUrl?: string | null;
}

export interface TaskLinkedDocumentDraft {
    linked_document_type: string;
    linked_document_id: string;
    kind: string;
    title: string | null;
}

export type TaskDocumentExisting = Pick<
    TaskDocument,
    | 'id'
    | 'kind'
    | 'title'
    | 'mime'
    | 'size'
    | 'file_url'
    | 'linked_document_type'
    | 'linked_document_id'
>;

export type InventoryDocumentRef = InventoryDocument;
export type TaskDocumentRow = TaskDocumentExisting;

export interface TaskChecklistStepDraft {
    id?: string | null;
    title: string;
    instructions: string;
    assigned_member_id: string;
    estimated_minutes: string;
    is_required: boolean;
}

export interface TaskMaterialDraft {
    id?: string | null;
    inventory_item_id: string | null;
    name: string;
    quantity: string;
    unit: string;
    cost_minor?: number | null;
    currency?: string | null;
    stock?: number | null;
    available?: boolean;
    stock_status?: string | null;
}

export interface TaskReminderDraft {
    id?: string | null;
    offset_minutes: number | null;
    remind_at: string;
    recipient_member_ids: string[];
}

export interface TaskNewContactDraft {
    display_name: string;
    type: string;
    email: string;
    phone: string;
}

export interface TaskRecurrenceDraft {
    mode: TaskRecurrenceMode;
    frequency: TaskRecurrenceFrequency;
    interval: string;
    starts_at: string;
    weekdays: number[];
    ends_at: string;
}

export interface TaskEconomyLinkFormDraft {
    transaction_id: string;
    new_expense: {
        title: string;
        amount: string;
        currency: string;
        occurred_at: string;
    } | null;
}

export interface TaskPaginator<T> {
    data: T[];
    meta: PaginationMeta;
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
}

export interface TaskPrefill {
    inventory_item_id?: string;
    location_id?: string;
    incident_id?: string;
    template_id?: string;
    due_date?: string;
    kind?: string;
    category?: string;
    chip?: string;
    search?: string;
    [key: string]: string | undefined;
}
