export const HOUSEHOLD_COLORS = [
    { value: '#1E6B63', key: 'sage' },
    { value: '#B45339', key: 'terracotta' },
    { value: '#3B5B8C', key: 'indigo' },
    { value: '#9A6B26', key: 'amber' },
    { value: '#7A4972', key: 'plum' },
    { value: '#1F6E8C', key: 'ocean' },
] as const;

export const DEFAULT_HOUSEHOLD_COLOR = HOUSEHOLD_COLORS[0].value;

export function householdColorKey(value: string | null | undefined): string {
    const normalized = (value || DEFAULT_HOUSEHOLD_COLOR).toUpperCase();
    const color = HOUSEHOLD_COLORS.find(
        (item) => item.value.toUpperCase() === normalized,
    );

    return color?.key ?? 'sage';
}

export function householdColorValue(value: string | null | undefined): string {
    const normalized = (value || DEFAULT_HOUSEHOLD_COLOR).toUpperCase();
    const color = HOUSEHOLD_COLORS.find(
        (item) => item.value.toUpperCase() === normalized,
    );

    return color?.value ?? DEFAULT_HOUSEHOLD_COLOR;
}
