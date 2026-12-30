import { formatMoney } from '@/lib/inventory';
import type {
    IncidentOperationalStatus,
    IncidentSeverity,
    TaskCategory,
    TaskDocument,
    TaskKind,
    TaskMaintenanceType,
    TaskMember,
    TaskMemberOption,
    TaskOccurrenceStatus,
    TaskPriority,
    TaskRecurrenceFrequency,
    TaskRecurrenceMode,
    TaskResult,
    TaskRoutineMode,
    TaskState,
} from '@/types/tasks';

type Translate = (...args: any[]) => string;

export function tasksUrl(householdId: string, path = ''): string {
    const base = `/households/${householdId}/tasks`;
    const suffix = path.replace(/^\/+/, '');

    return suffix ? `${base}/${suffix}` : base;
}

export function memberName(
    member: TaskMember | TaskMemberOption | null | undefined,
): string {
    if (!member) {
        return '';
    }

    if ('user' in member) {
        return (
            member.user?.name ??
            member.contact?.display_name ??
            member.user?.email ??
            ''
        );
    }

    return member.name ?? '';
}

export function memberInitials(name: string | null | undefined): string {
    if (!name) {
        return '?';
    }

    const parts = name.trim().split(/\s+/u).filter(Boolean);

    if (parts.length === 0) {
        return '?';
    }

    if (parts.length === 1) {
        return Array.from(parts[0])[0]?.toUpperCase() ?? '?';
    }

    return (
        (Array.from(parts[0])[0] ?? '') +
        (Array.from(parts[parts.length - 1])[0] ?? '')
    ).toUpperCase();
}

export function taskKindLabel(t: Translate, kind?: string | null): string {
    if (!kind) {
        return '';
    }

    return t(`tasks.kinds.${kind}`);
}

export function taskCategoryLabel(
    t: Translate,
    category?: string | null,
): string {
    if (!category) {
        return '';
    }

    return t(`tasks.categories.${category}`);
}

export function taskPriorityLabel(
    t: Translate,
    priority?: string | null,
): string {
    if (!priority) {
        return '';
    }

    return t(`tasks.priorities.${priority}`);
}

export function taskStateLabel(t: Translate, state?: string | null): string {
    if (!state) {
        return '';
    }

    return t(`tasks.states.${state}`);
}

export function occurrenceStatusLabel(
    t: Translate,
    status?: string | null,
): string {
    if (!status) {
        return '';
    }

    return t(`tasks.occurrenceStatuses.${status}`);
}

export function routineModeLabel(
    t: Translate,
    mode?: TaskRoutineMode | string | null,
): string {
    if (!mode) {
        return '';
    }

    return t(`tasks.routineModes.${mode}`);
}

export function maintenanceTypeLabel(
    t: Translate,
    type?: TaskMaintenanceType | string | null,
): string {
    if (!type) {
        return '';
    }

    return t(`tasks.maintenanceTypes.${type}`);
}

export function taskResultLabel(
    t: Translate,
    result?: TaskResult | string | null,
): string {
    if (!result) {
        return '';
    }

    return t(`tasks.results.${result}`);
}

export function incidentSeverityLabel(
    t: Translate,
    severity?: IncidentSeverity | string | null,
): string {
    if (!severity) {
        return '';
    }

    return t(`tasks.severities.${severity}`);
}

export function operationalStatusLabel(
    t: Translate,
    status?: IncidentOperationalStatus | string | null,
): string {
    if (!status) {
        return '';
    }

    return t(`tasks.operationalStatuses.${status}`);
}

export function formatRecurrence(
    t: Translate,
    locale: string,
    frequency?: TaskRecurrenceFrequency | string | null,
    interval?: number | null,
    weekdays?: number[] | null,
): string {
    if (!frequency) {
        return '';
    }

    const count = interval && interval > 1 ? interval : 1;

    if (count > 1) {
        const keyByFrequency: Record<string, string> = {
            daily: 'tasks.recurrence.everyDays',
            weekly: 'tasks.recurrence.everyWeeks',
            monthly: 'tasks.recurrence.everyMonths',
            yearly: 'tasks.recurrence.everyYears',
        };

        return t(
            keyByFrequency[frequency] ?? 'tasks.recurrence.frequencies.daily',
            {
                count,
            },
        );
    }

    if (
        frequency === 'weekly' &&
        Array.isArray(weekdays) &&
        weekdays.length === 1
    ) {
        const weekday = weekdayName(locale, Number(weekdays[0]));

        return t('tasks.recurrence.onWeekday', { weekday });
    }

    return t(`tasks.recurrence.frequencies.${frequency}`);
}

export function weekdayName(locale: string, isoWeekday: number): string {
    const reference = new Date(Date.UTC(2024, 0, 1 + ((isoWeekday + 6) % 7)));

    try {
        return new Intl.DateTimeFormat(locale, { weekday: 'long' }).format(
            reference,
        );
    } catch {
        return String(isoWeekday);
    }
}

export function parseIsoDate(value: string): Date {
    return new Date(`${value.slice(0, 10)}T00:00:00`);
}

export function toIsoDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function localTodayIso(): string {
    return toIsoDate(new Date());
}

export function addDaysIso(value: string, days: number): string {
    const date = parseIsoDate(value);
    date.setDate(date.getDate() + days);

    return toIsoDate(date);
}

export function addMonthsIso(value: string, months: number): string {
    const date = parseIsoDate(value);
    date.setDate(1);
    date.setMonth(date.getMonth() + months);

    return toIsoDate(date);
}

export function startOfWeekIso(value: string): string {
    const date = parseIsoDate(value);
    const day = date.getDay();
    const offset = day === 0 ? -6 : 1 - day;
    date.setDate(date.getDate() + offset);

    return toIsoDate(date);
}

export function formatTaskDate(
    value: string | null | undefined,
    locale: string,
    options?: Intl.DateTimeFormatOptions,
): string {
    if (!value) {
        return '';
    }

    const date = value.length <= 10 ? parseIsoDate(value) : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    try {
        return new Intl.DateTimeFormat(locale, {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            ...options,
        }).format(date);
    } catch {
        return value;
    }
}

export function formatTaskDateTime(
    value: string | null | undefined,
    locale: string,
): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    try {
        return new Intl.DateTimeFormat(locale, {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    } catch {
        return value;
    }
}

export function formatTaskTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return value.slice(0, 5);
}

export function formatRelativeDate(
    t: Translate,
    value: string | null | undefined,
    today: string,
    locale: string,
): string {
    if (!value) {
        return '';
    }

    const day = value.slice(0, 10);

    if (day === today) {
        return t('tasks.common.today');
    }

    if (day === addDaysIso(today, 1)) {
        return t('tasks.common.tomorrow');
    }

    if (day === addDaysIso(today, -1)) {
        return t('tasks.common.yesterday');
    }

    return formatTaskDate(day, locale, {
        day: 'numeric',
        month: 'short',
        year: undefined,
    });
}

export function formatMinutes(
    t: Translate,
    value: number | null | undefined,
): string {
    const minutes = Math.max(0, Math.round(Number(value ?? 0)));

    if (minutes < 60) {
        return t('tasks.units.minutes', { count: minutes });
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (rest === 0) {
        return t('tasks.units.hours', { count: hours });
    }

    return t('tasks.units.hoursMinutes', { hours, minutes: rest });
}

export function formatTaskMoney(
    amountMinor: number | null | undefined,
    currency: string | null | undefined,
    locale: string,
): string {
    if (amountMinor === null || amountMinor === undefined) {
        return '';
    }

    return formatMoney(amountMinor, currency ?? 'EUR', locale);
}

export function formatMeasurementValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '—';
    }

    if (typeof value === 'string' || typeof value === 'number') {
        return String(value);
    }

    try {
        return JSON.stringify(value);
    } catch {
        return String(value);
    }
}

export function memberLabel(
    t: Translate,
    memberId: string | null | undefined,
    members: Array<TaskMember | TaskMemberOption>,
): string {
    if (!memberId) {
        return t('tasks.members.unassigned');
    }

    const found = members.find((member) => member.id === memberId);

    return memberName(found) || t('tasks.members.unnamed');
}

/**
 * Status key used by routine cards and headers.
 */
export function routineStatusKey(routine: {
    routine_mode?: string | null;
    progress?: { occurrence_status?: string | null; percent?: number } | null;
    state?: string | null;
}): 'in_progress' | 'on_demand' | 'scheduled' | 'archived' {
    if (routine.state === 'archived') {
        return 'archived';
    }

    if (routine.progress?.occurrence_status === 'in_progress') {
        return 'in_progress';
    }

    if (routine.routine_mode === 'on_demand') {
        return 'on_demand';
    }

    return 'scheduled';
}

export function taskCategoryOptions(): TaskCategory[] {
    return [
        'cleaning',
        'organization',
        'garden',
        'pets',
        'maintenance',
        'repairs',
        'administration',
    ];
}

export function taskPriorityOptions(): TaskPriority[] {
    return ['low', 'normal', 'high'];
}

export function taskKindOptions(): TaskKind[] {
    return ['task', 'routine', 'maintenance'];
}

export function taskStateOptions(): TaskState[] {
    return [
        'pending',
        'in_progress',
        'waiting',
        'completed',
        'cancelled',
        'archived',
    ];
}

export function taskOccurrenceStatusOptions(): TaskOccurrenceStatus[] {
    return [
        'pending',
        'in_progress',
        'paused',
        'completed',
        'skipped',
        'cancelled',
    ];
}

export function taskDocumentKindLabel(
    t: Translate,
    kind?: string | null,
): string {
    if (!kind) {
        return '';
    }

    return t(`tasks.documentKinds.${kind}`);
}

export function taskDocumentKindOptions(t: Translate): Array<{
    value: string;
    label: string;
}> {
    return ['invoice', 'certificate', 'manual', 'photo', 'other'].map(
        (value) => ({
            value,
            label: taskDocumentKindLabel(t, value),
        }),
    );
}

export function taskResultOptions(t: Translate): Array<{
    value: TaskResult;
    label: string;
}> {
    return [
        { value: 'correct', label: t('tasks.results.correctNoIncidents') },
        { value: 'with_incidents', label: t('tasks.results.with_incidents') },
        { value: 'incorrect', label: t('tasks.results.incorrect') },
    ];
}

export function taskReminderOffsets(): number[] {
    return [15, 60, 1440, 4320];
}

export function reminderOffsetLabel(t: Translate, minutes: number): string {
    const keys: Record<number, string> = {
        15: 'tasks.form.reminders.offsets.minutes15',
        60: 'tasks.form.reminders.offsets.hour1',
        1440: 'tasks.form.reminders.offsets.day1',
        4320: 'tasks.form.reminders.offsets.days3',
    };

    return t(keys[minutes] ?? 'tasks.form.reminders.offsets.custom', {
        minutes,
    });
}

export type NumberInputValue = string | number | null | undefined;

export function numberInputValue(value: NumberInputValue): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
}

export function parseOptionalNumber(value: NumberInputValue): number | null {
    const normalized = numberInputValue(value).trim().replace(',', '.');

    if (normalized === '') {
        return null;
    }

    const parsed = Number(normalized);

    return Number.isFinite(parsed) ? parsed : null;
}

export function decimalToMinor(value: NumberInputValue): number | null {
    const parsed = parseOptionalNumber(value);

    return parsed === null ? null : Math.round(parsed * 100);
}

export function toDateTimeLocalValue(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

export function combineDateAndTime(
    date: string | null | undefined,
    time: string | null | undefined,
): string | null {
    if (!date) {
        return null;
    }

    const cleanTime = time && time.length >= 5 ? time.slice(0, 5) : '';

    return `${date} ${cleanTime || '00:00'}:00`;
}

export function dateFromDateTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    if (/^\d{4}-\d{2}-\d{2}/.test(value)) {
        return value.slice(0, 10);
    }

    return toDateTimeLocalValue(value).slice(0, 10);
}

export function timeFromDateTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const local = toDateTimeLocalValue(value);

    if (local.length >= 16) {
        return local.slice(11, 16);
    }

    if (/^\d{2}:\d{2}/.test(value)) {
        return value.slice(0, 5);
    }

    return '';
}

export interface RecurrencePreviewInput {
    mode: TaskRecurrenceMode | string | null;
    frequency: TaskRecurrenceFrequency | string | null;
    interval: number | string | null;
    startsAt: string | null | undefined;
    weekdays?: number[];
}

/**
 * Preview the next occurrences for the unified form before saving.
 */
export function previewRecurrenceDates(
    input: RecurrencePreviewInput,
    count = 4,
    from?: string,
): string[] {
    if (!input.frequency) {
        return [];
    }

    const interval = Math.max(1, Number(input.interval ?? 1));
    const start = (input.startsAt || from || localTodayIso()).slice(0, 10);
    const weekdays =
        Array.isArray(input.weekdays) && input.weekdays.length > 0
            ? [...new Set(input.weekdays.map(Number))].sort((a, b) => a - b)
            : [];

    const results: string[] = [];
    let cursor = parseIsoDate(start);
    let guard = 0;

    if (input.frequency === 'weekly' && weekdays.length > 0) {
        const anchor = parseIsoDate(start);

        for (let offset = 0; offset < 7; offset += 1) {
            const candidate = new Date(anchor);
            candidate.setDate(anchor.getDate() + offset);
            const isoWeekday =
                candidate.getDay() === 0 ? 7 : candidate.getDay();

            if (weekdays.includes(isoWeekday)) {
                cursor = candidate;

                break;
            }
        }
    }

    while (results.length < count && guard < 200) {
        guard += 1;

        if (cursor >= parseIsoDate(start)) {
            results.push(toIsoDate(cursor));
        }

        if (input.frequency === 'daily') {
            cursor = parseIsoDate(addDaysIso(toIsoDate(cursor), interval));
        } else if (input.frequency === 'weekly') {
            if (weekdays.length > 0) {
                let next = parseIsoDate(addDaysIso(toIsoDate(cursor), 1));
                let steps = 0;

                while (
                    !weekdays.includes(
                        next.getDay() === 0 ? 7 : next.getDay(),
                    ) &&
                    steps < 30
                ) {
                    next = parseIsoDate(addDaysIso(toIsoDate(next), 1));
                    steps += 1;
                }

                cursor = next;
            } else {
                cursor = parseIsoDate(
                    addDaysIso(toIsoDate(cursor), interval * 7),
                );
            }
        } else if (input.frequency === 'monthly') {
            const day = cursor.getDate();
            const nextMonth = new Date(
                cursor.getFullYear(),
                cursor.getMonth() + interval,
                1,
            );
            const lastDay = new Date(
                nextMonth.getFullYear(),
                nextMonth.getMonth() + 1,
                0,
            ).getDate();
            nextMonth.setDate(Math.min(day, lastDay));
            cursor = nextMonth;
        } else {
            const next = new Date(cursor);
            next.setFullYear(next.getFullYear() + interval);
            cursor = next;
        }
    }

    return results.slice(0, count);
}

export function documentLabel(document: {
    kind: string;
    title?: string | null;
}): string {
    return document.title ?? '';
}

export function fileExtension(name: string): string {
    const parts = name.split('.');
    const ext = parts.length > 1 ? parts.pop() : '';

    return (ext ?? '').toUpperCase();
}

export function formatDocumentSize(size: number | null | undefined): string {
    if (!size || size <= 0) {
        return '';
    }

    if (size >= 1024 * 1024) {
        return `${(size / (1024 * 1024)).toFixed(1)} MB`;
    }

    return `${Math.max(1, Math.round(size / 1024))} KB`;
}

export type TaskDocumentRow = Pick<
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

export interface TaskExecutionDraftPhoto {
    name: string;
    type: string;
    dataUrl: string;
}

export interface TaskExecutionDraft {
    measurements: Array<{ label: string; value: string }>;
    notes: string;
    photos: TaskExecutionDraftPhoto[];
}

export function executionDraftKey(
    taskId: string,
    occurrenceId: string | null | undefined,
): string {
    return `tasks:execution-draft:${taskId}:${occurrenceId ?? 'active'}`;
}

export function readExecutionDraft(key: string): TaskExecutionDraft | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const raw = window.sessionStorage.getItem(key);

        if (!raw) {
            return null;
        }

        const parsed = JSON.parse(raw) as Partial<TaskExecutionDraft>;

        return {
            measurements: Array.isArray(parsed.measurements)
                ? parsed.measurements
                      .filter(
                          (row): row is { label: string; value: string } =>
                              typeof row?.label === 'string' &&
                              typeof row?.value === 'string',
                      )
                      .map((row) => ({ ...row }))
                : [],
            notes: typeof parsed.notes === 'string' ? parsed.notes : '',
            photos: Array.isArray(parsed.photos) ? parsed.photos : [],
        };
    } catch {
        return null;
    }
}

export function writeExecutionDraft(
    key: string,
    draft: TaskExecutionDraft,
): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.sessionStorage.setItem(key, JSON.stringify(draft));
    } catch {
        // Storage can be unavailable or full; the in-page draft still works.
    }
}

export async function fileToDataUrl(file: File): Promise<string> {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result ?? ''));
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
}

export async function taskFilesToDraftPhotos(
    files: File[],
): Promise<TaskExecutionDraftPhoto[]> {
    const rows: TaskExecutionDraftPhoto[] = [];

    for (const file of files) {
        try {
            rows.push({
                name: file.name,
                type: file.type || 'image/jpeg',
                dataUrl: await fileToDataUrl(file),
            });
        } catch {
            // Skip files that cannot be read into the session draft.
        }
    }

    return rows;
}

export async function draftPhotosToTaskFiles(
    photos: TaskExecutionDraftPhoto[],
): Promise<File[]> {
    const files: File[] = [];

    for (const photo of photos) {
        try {
            const response = await fetch(photo.dataUrl);
            const blob = await response.blob();
            files.push(new File([blob], photo.name, { type: photo.type }));
        } catch {
            // Ignore malformed stored draft photos.
        }
    }

    return files;
}

function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(
        new RegExp(
            `(?:^|; )${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}=([^;]+)`,
        ),
    );

    return match ? decodeURIComponent(match[1]) : null;
}

/**
 * Submit a Tareas web action without following its Inertia redirect, so a page
 * can stay on its current tab (for example Family rotations) and reload props.
 */
export async function performTaskAction(
    url: string,
    method: 'post' | 'put' | 'patch' | 'delete' = 'post',
    payload: Record<string, unknown> = {},
): Promise<{ ok: boolean; errors: Record<string, string> }> {
    const token = readCookie('XSRF-TOKEN');

    try {
        const response = await fetch(url, {
            method: method.toUpperCase(),
            credentials: 'same-origin',
            redirect: 'manual',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-XSRF-TOKEN': token } : {}),
            },
            body: JSON.stringify(payload),
        });

        if (
            response.status === 0 ||
            (response.status >= 200 && response.status < 400)
        ) {
            return { ok: true, errors: {} };
        }

        const errors: Record<string, string> = {};

        try {
            const body = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[] | string>;
            };

            if (body.errors) {
                for (const [key, value] of Object.entries(body.errors)) {
                    errors[key] = Array.isArray(value)
                        ? (value[0] ?? '')
                        : value;
                }
            } else if (body.message) {
                errors.form = body.message;
            }
        } catch {
            errors.form = `${response.status}`;
        }

        return { ok: false, errors };
    } catch {
        return { ok: false, errors: { form: 'network' } };
    }
}
