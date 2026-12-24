const CURRENCY_SYMBOLS: Record<string, string> = {
    EUR: '€',
    USD: '$',
    GBP: '£',
};

/**
 * Return the display symbol of a currency code, falling back to the code itself.
 */
export function currencySymbol(currency: string): string {
    const code = currency.toUpperCase();

    return CURRENCY_SYMBOLS[code] ?? code;
}

/**
 * Format a currency code for selectors and tabs, for example `EUR (€)`.
 */
export function currencyLabel(currency: string): string {
    const code = currency.toUpperCase();

    return CURRENCY_SYMBOLS[code]
        ? `${code} (${CURRENCY_SYMBOLS[code]})`
        : code;
}

/**
 * Format a minor-unit amount with the locale number separators and a trailing currency symbol,
 * matching the economy designs (`3.420,50 €` in Spanish, `3,420.50 €` in English).
 */
export function formatCurrencyAmount(
    minor: number,
    currency: string,
    locale: string,
    decimalPlaces = 2,
): string {
    const value = minor / 10 ** decimalPlaces;
    const formatted = new Intl.NumberFormat(locale, {
        minimumFractionDigits: decimalPlaces,
        maximumFractionDigits: decimalPlaces,
    }).format(value);

    return `${formatted} ${currencySymbol(currency)}`;
}

/**
 * Format a signed minor-unit amount with an explicit plus or minus sign.
 */
export function formatSignedCurrencyAmount(
    minor: number,
    currency: string,
    locale: string,
    decimalPlaces = 2,
): string {
    const prefix = minor > 0 ? '+' : minor < 0 ? '-' : '';

    return `${prefix}${formatCurrencyAmount(
        Math.abs(minor),
        currency,
        locale,
        decimalPlaces,
    )}`;
}

/**
 * Format a date as the short localized label used across the economy screens.
 */
export function formatEconomyDate(
    value: string | null | undefined,
    locale: string,
): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat(locale, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

/**
 * Build up to two uppercase initials from a display name.
 */
export function initialsOf(name: string | null | undefined): string {
    return (name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}
