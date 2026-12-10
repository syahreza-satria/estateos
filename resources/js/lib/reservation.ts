import type { Badge } from '@/components/ui';

export type StatusValue =
    | 'tentatif'
    | 'terkonfirmasi'
    | 'menginap'
    | 'check_out'
    | 'batal'
    | 'no_show';

export const statusLabel: Record<StatusValue, string> = {
    tentatif: 'Tentatif',
    terkonfirmasi: 'Terkonfirmasi',
    menginap: 'Menginap',
    check_out: 'Check-out',
    batal: 'Batal',
    no_show: 'No-show',
};

/** Warna blok di kalender (kontras teks >= 4.5:1). */
export const statusBlock: Record<StatusValue, string> = {
    tentatif: 'bg-amber-200 text-amber-950 border-amber-500',
    terkonfirmasi: 'bg-sky-200 text-sky-950 border-sky-600',
    menginap: 'bg-emerald-700 text-white border-emerald-900',
    check_out: 'bg-stone-300 text-stone-900 border-stone-500',
    batal: 'bg-red-100 text-red-900 border-red-400',
    no_show: 'bg-red-100 text-red-900 border-red-400',
};

export const statusTone: Record<
    StatusValue,
    Parameters<typeof Badge>[0]['tone']
> = {
    tentatif: 'amber',
    terkonfirmasi: 'green',
    menginap: 'green',
    check_out: 'stone',
    batal: 'red',
    no_show: 'red',
};

export type Source = { value: string; label: string; ota: boolean };
