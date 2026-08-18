import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';
import { formatBs, formatBsIso, toBs } from '@/lib/nepaliDate';

export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}

/**
 * Nepal groups digits in the lakh/crore system (1,23,45,678), not the western
 * thousands system. Intl has no locale that does this for NPR, so group by hand.
 */
export function groupNepali(amount: number, decimals = 0): string {
    const negative = amount < 0;
    const fixed = Math.abs(amount).toFixed(decimals);
    const [whole, fraction] = fixed.split('.');

    let grouped = whole;
    if (whole.length > 3) {
        const last3 = whole.slice(-3);
        const rest = whole.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
        grouped = `${rest},${last3}`;
    }

    const result = fraction ? `${grouped}.${fraction}` : grouped;
    return negative ? `-${result}` : result;
}

export function formatCurrency(amount: number | null | undefined, currency = 'NPR'): string {
    if (amount == null) return '—';
    const symbol = currency === 'NPR' ? 'Rs.' : currency;
    return `${symbol} ${groupNepali(Number(amount))}`;
}

/** "Rs. 1.5 Cr" — for KPI tiles, lead budgets and Kanban cards. */
export function formatCurrencyShort(amount: number | null | undefined, currency = 'NPR'): string {
    if (amount == null) return '—';

    const symbol = currency === 'NPR' ? 'Rs.' : currency;
    const value = Number(amount);
    const abs = Math.abs(value);

    const [divisor, suffix] =
        abs >= 10_000_000 ? [10_000_000, 'Cr'] : abs >= 100_000 ? [100_000, 'L'] : abs >= 1000 ? [1000, 'K'] : [1, ''];

    const scaled = (value / divisor).toFixed(2).replace(/\.?0+$/, '');
    return `${symbol} ${scaled}${suffix ? ` ${suffix}` : ''}`;
}

/** Bikram Sambat, the calendar Nepali staff and buyers actually work in. */
export function formatDate(date: string | null | undefined): string {
    if (!date) return '—';
    const bs = toBs(date);
    return bs ? formatBs(bs) : formatDateAd(date);
}

export function formatDateBsIso(date: string | null | undefined): string {
    if (!date) return '—';
    const bs = toBs(date);
    return bs ? formatBsIso(bs) : formatDateAd(date);
}

export function formatDateAd(date: string | null | undefined): string {
    if (!date) return '—';
    return new Intl.DateTimeFormat('en-GB', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    }).format(new Date(date));
}

/** "17 Shrawan 2081 · 1 Aug 2024" — for detail pages, receipts and agreements. */
export function formatDateDual(date: string | null | undefined): string {
    if (!date) return '—';
    const bs = toBs(date);
    return bs ? `${formatBs(bs)} · ${formatDateAd(date)}` : formatDateAd(date);
}

export function formatDateTime(date: string | null | undefined): string {
    if (!date) return '—';

    const time = new Intl.DateTimeFormat('en-GB', {
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(date));

    return `${formatDate(date)}, ${time}`;
}

export function getInitials(name: string): string {
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
}
