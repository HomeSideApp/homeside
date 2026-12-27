import {
    Archive,
    Box,
    Boxes,
    Building2,
    Cog,
    DoorOpen,
    Gamepad2,
    Home,
    Laptop,
    Layers,
    MapPin,
    Package,
    Puzzle,
    Refrigerator,
    SprayCan,
    UtensilsCrossed,
    Warehouse,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

export const INVENTORY_LOCATION_TYPES: Array<{
    value: string;
    icon: string;
}> = [
    { value: 'floor', icon: 'Layers' },
    { value: 'room', icon: 'DoorOpen' },
    { value: 'cupboard', icon: 'Archive' },
    { value: 'shelf', icon: 'Boxes' },
    { value: 'tray', icon: 'Box' },
    { value: 'drawer', icon: 'Archive' },
    { value: 'box', icon: 'Box' },
    { value: 'garage', icon: 'Warehouse' },
    { value: 'storage', icon: 'Warehouse' },
    { value: 'custom', icon: 'MapPin' },
];

export const INVENTORY_CATEGORY_ICONS: readonly string[] = [
    'Wrench',
    'Refrigerator',
    'Laptop',
    'Building2',
    'UtensilsCrossed',
    'SprayCan',
    'Gamepad2',
    'Puzzle',
    'Cog',
    'Package',
    'Box',
    'Archive',
];

export const INVENTORY_CATEGORY_COLORS: readonly string[] = [
    '#F97316',
    '#3B82F6',
    '#8B5CF6',
    '#64748B',
    '#EC4899',
    '#10B981',
    '#F59E0B',
    '#06B6D4',
    '#94A3B8',
    '#EF4444',
];

export const INVENTORY_CATEGORY_KINDS = [
    'object',
    'asset',
    'consumable',
    'spare',
    'accessory',
] as const;

export const INVENTORY_ARCHIVE_REASONS = [
    'substituted_by_new',
    'end_of_life',
    'sold_or_donated',
    'recycled',
    'other',
] as const;

const iconMap: Record<string, LucideIcon> = {
    Archive,
    Box,
    Boxes,
    Building2,
    Cog,
    DoorOpen,
    Gamepad2,
    Home,
    Laptop,
    Layers,
    MapPin,
    Package,
    Puzzle,
    Refrigerator,
    SprayCan,
    UtensilsCrossed,
    Warehouse,
    Wrench,
};

export function inventoryIcon(name?: string | null): LucideIcon {
    if (!name) {
        return Package;
    }

    return iconMap[name] ?? Package;
}

export function locationIcon(type: string): LucideIcon {
    switch (type) {
        case 'home':
            return Home;
        case 'floor':
            return Layers;
        case 'room':
            return DoorOpen;
        case 'cupboard':
            return Archive;
        case 'shelf':
            return Boxes;
        case 'tray':
            return Box;
        case 'drawer':
            return Archive;
        case 'box':
            return Box;
        case 'garage':
        case 'storage':
            return Warehouse;
        default:
            return MapPin;
    }
}

export function inventoryUrl(householdId: string, path = ''): string {
    const base = `/households/${householdId}/inventory`;
    const suffix = path.replace(/^\/+/, '');

    return suffix ? `${base}/${suffix}` : base;
}

export function inventoryItemUrl(
    householdId: string,
    itemId: string,
    suffix = '',
): string {
    const tail = suffix.replace(/^\/+/, '');

    return inventoryUrl(
        householdId,
        `items/${itemId}${tail ? `/${tail}` : ''}`,
    );
}

export function inventoryLocationUrl(
    householdId: string,
    locationId: string,
    suffix = '',
): string {
    const tail = suffix.replace(/^\/+/, '');

    return inventoryUrl(
        householdId,
        `locations/${locationId}${tail ? `/${tail}` : ''}`,
    );
}

export function inventoryLoansUrl(householdId: string): string {
    return inventoryUrl(householdId, 'loans');
}

export function numberOf(value: number | string | null | undefined): number {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
}

export function formatQuantity(value: number | string): string {
    const parsed = numberOf(value);

    return Number.isInteger(parsed)
        ? String(parsed)
        : parsed.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
}

export function formatDate(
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

    return new Intl.DateTimeFormat(locale, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

export function formatDateTime(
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

    return new Intl.DateTimeFormat(locale, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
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
 * POST a web action without triggering an Inertia redirect visit.
 *
 * Used for sequential bulk actions whose controller redirects to an item page.
 * The request still targets a web route and sends the CSRF cookie token.
 */
export async function postInventoryWebAction(
    url: string,
    payload: Record<string, unknown>,
): Promise<{ ok: boolean; errors: Record<string, string> }> {
    const token = readCookie('XSRF-TOKEN');
    const response = await fetch(url, {
        method: 'POST',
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
                errors[key] = Array.isArray(value) ? (value[0] ?? '') : value;
            }
        } else if (body.message) {
            errors.form = body.message;
        }
    } catch {
        errors.form = `${response.status}`;
    }

    return { ok: false, errors };
}

export const INVENTORY_UNITS = [
    'unit',
    'box',
    'liter',
    'kilogram',
    'gram',
    'pack',
    'set',
    'meter',
] as const;

export const INVENTORY_CONDITIONS = [
    'new',
    'good',
    'fair',
    'needs_repair',
    'out_of_service',
] as const;

export const INVENTORY_OWNER_TYPES = ['household', 'member'] as const;

export const INVENTORY_ACQUISITION_METHODS = [
    'purchase',
    'gift',
    'donation',
    'inheritance',
    'other',
] as const;

export const INVENTORY_CONDITION_AT_ACQUISITION = [
    'new',
    'used',
    'refurbished',
] as const;

export const INVENTORY_RELATION_TYPES = [
    'part_of',
    'accessory',
    'installed_with',
    'consumable',
    'spare',
] as const;

export const INVENTORY_COMPONENT_RELATION_TYPES = [
    'part_of',
    'accessory',
    'installed_with',
] as const;

export const INVENTORY_CONSUMABLE_RELATION_TYPES = [
    'consumable',
    'spare',
] as const;

export const INVENTORY_MAINTENANCE_FREQUENCIES = [
    'monthly',
    'quarterly',
    'semiannual',
    'annual',
    'one_time',
    'custom',
] as const;

export const INVENTORY_INTERVAL_UNITS = [
    'day',
    'week',
    'month',
    'year',
] as const;

export const INVENTORY_INCIDENT_IMPACTS = [
    'out_of_service',
    'limited',
    'preventive',
] as const;

export const INVENTORY_DOCUMENT_KINDS = [
    'invoice',
    'manual',
    'certificate',
    'warranty',
    'photo',
    'other',
] as const;

export const INVENTORY_WARRANTY_STATUSES = [
    'active',
    'expiring_soon',
    'expired',
    'inactive',
] as const;

export const BLOCK_KEYS = [
    'technical',
    'acquisition',
    'warranties',
    'installation',
    'documents',
    'maintenance',
    'components',
    'consumables',
    'restock',
    'photos',
] as const;

export type InventoryBlockKey = (typeof BLOCK_KEYS)[number];

export const INVENTORY_SUGGESTED_BLOCKS: Record<string, readonly string[]> = {
    object: [
        'technical',
        'acquisition',
        'warranties',
        'installation',
        'maintenance',
        'documents',
    ],
    asset: [
        'technical',
        'acquisition',
        'warranties',
        'installation',
        'maintenance',
        'documents',
    ],
    consumable: ['acquisition', 'restock', 'consumables', 'documents'],
    spare: ['acquisition', 'restock', 'consumables', 'components'],
    accessory: ['technical', 'acquisition', 'components', 'documents'],
};

export function formatMoney(
    amountMinor: number | null | undefined,
    currency: string | null | undefined,
    locale: string,
): string {
    if (amountMinor === null || amountMinor === undefined) {
        return '';
    }

    const amount = Number(amountMinor) / 100;

    try {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: (currency ?? 'EUR').toUpperCase(),
        }).format(amount);
    } catch {
        return `${amount.toFixed(2)} ${(currency ?? 'EUR').toUpperCase()}`;
    }
}

export function formatBytes(size: number | null | undefined): string {
    if (size === null || size === undefined || size <= 0) {
        return '—';
    }

    if (size < 1024) {
        return `${size} B`;
    }

    if (size < 1024 * 1024) {
        return `${(size / 1024).toFixed(0)} KB`;
    }

    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

export function todayIso(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

export function dateInputValue(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return value.slice(0, 10);
}

/**
 * Submit a web form action that redirects to a created item and resolve the
 * new item id from the followed redirect URL. Used by create-and-link flows
 * whose two web endpoints are otherwise independent Inertia visits.
 */
export async function createInventoryItemFromWeb(
    url: string,
    payload: Record<string, unknown>,
): Promise<{
    ok: boolean;
    itemId: string | null;
    errors: Record<string, string>;
}> {
    const token = readCookie('XSRF-TOKEN');
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        redirect: 'follow',
        headers: {
            Accept: 'text/html,application/xhtml+xml',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify(payload),
    });

    if (response.ok) {
        const match = new URL(response.url).pathname.match(/\/items\/([^/]+)$/);

        if (match) {
            return { ok: true, itemId: match[1], errors: {} };
        }
    }

    return {
        ok: false,
        itemId: null,
        errors: {
            form: `${response.status}`,
        },
    };
}
