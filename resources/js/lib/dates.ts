/** Tanggal disimpan sebagai string "YYYY-MM-DD"; hitung di UTC agar tidak terpengaruh zona waktu browser. */

const MS_PER_DAY = 86_400_000;

function toUtc(date: string): number {
    const [y, m, d] = date.split('-').map(Number);

    return Date.UTC(y, m - 1, d);
}

export function addDays(date: string, days: number): string {
    return new Date(toUtc(date) + days * MS_PER_DAY).toISOString().slice(0, 10);
}

/** Hasilnya selalu tanggal 1 di bulan tujuan, agar 31 Januari + 1 tidak melompati Februari. */
export function addMonths(date: string, months: number): string {
    const [y, m] = date.split('-').map(Number);

    return new Date(Date.UTC(y, m - 1 + months, 1)).toISOString().slice(0, 10);
}

export function diffDays(from: string, to: string): number {
    return Math.round((toUtc(to) - toUtc(from)) / MS_PER_DAY);
}

const longFormat = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});
const shortFormat = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});
const weekdayFormat = new Intl.DateTimeFormat('id-ID', {
    weekday: 'short',
    timeZone: 'UTC',
});
const monthFormat = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

export const formatDate = (date: string) => longFormat.format(toUtc(date));
export const formatShort = (date: string) => shortFormat.format(toUtc(date));
export const weekday = (date: string) => weekdayFormat.format(toUtc(date));
export const monthLabel = (date: string) => monthFormat.format(toUtc(date));
export const dayOfMonth = (date: string) => Number(date.slice(8, 10));
export const isWeekend = (date: string) => {
    const d = new Date(toUtc(date)).getUTCDay();

    return d === 0 || d === 6;
};
