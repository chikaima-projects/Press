export function formatBillingPrice(amount: number, currency = 'USD') {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
    }).format(amount / 100);
}

export function formatBillingDate(value: string | number) {
    const date = typeof value === 'number' ? new Date(value * 1000) : new Date(value);

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    }).format(date);
}

/** "Dec 9, 2026": for tight spaces such as stat tiles and lists. */
export function formatShortDate(value: string | number) {
    const date = typeof value === 'number' ? new Date(value * 1000) : new Date(value);

    return new Intl.DateTimeFormat('en-US', { year: 'numeric', month: 'short', day: 'numeric' }).format(date);
}

/**
 * How much paying yearly saves against twelve monthly payments, rounded
 * down so it is never overstated. Null when a plan lacks either price or
 * the yearly price saves nothing.
 */
export function annualSavingPercent(prices: { interval: string; amount: number }[]): number | null {
    const monthly = prices.find((price) => price.interval === 'monthly')?.amount ?? 0;
    const annual = prices.find((price) => price.interval === 'annually')?.amount ?? 0;

    if (monthly <= 0 || annual <= 0) {
        return null;
    }

    const percent = Math.floor((1 - annual / (monthly * 12)) * 100);

    return percent >= 1 ? percent : null;
}
