export function formatDuration(seconds: number | null | undefined): string {
    if (!seconds || seconds <= 0) {
        return '';
    }

    if (seconds < 60) {
        return `${seconds}s`;
    }

    const minutes = Math.round(seconds / 60);

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;

        return remainingMinutes
            ? `${hours}h ${remainingMinutes}min`
            : `${hours}h`;
    }

    return `${minutes} min`;
}

export function formatQuantity(
    quantity: number | string | null | undefined,
): string {
    if (quantity === null || quantity === undefined || quantity === '') {
        return '';
    }

    const numeric = typeof quantity === 'number' ? quantity : Number(quantity);

    if (Number.isNaN(numeric)) {
        return String(quantity);
    }

    if (Number.isInteger(numeric)) {
        return String(numeric);
    }

    return String(Number(numeric.toFixed(2)));
}

export function formatAmount(
    quantity: number | string | null | undefined,
    unit: string | null | undefined,
    fallbackText?: string | null,
): string {
    const formatted = formatQuantity(quantity);

    if (!formatted) {
        return fallbackText ?? '';
    }

    return unit ? `${formatted} ${unit}` : formatted;
}
