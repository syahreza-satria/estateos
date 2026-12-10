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

/**
 * Warna catatan tempel di kalender (kontras teks >= 4.5:1).
 * Tentatif diberi garis putus-putus agar terbaca tanpa mengandalkan warna.
 */
export const statusBlock: Record<StatusValue, string> = {
    tentatif:
        'bg-lemon text-lemon-ink border-dashed border-lemon-ink/50 border',
    terkonfirmasi: 'bg-peri text-peri-ink',
    menginap: 'bg-teal text-teal-ink',
    check_out: 'bg-mist text-mist-ink',
    batal: 'bg-coral text-coral-ink',
    no_show: 'bg-coral text-coral-ink',
};

export const statusTone: Record<
    StatusValue,
    Parameters<typeof Badge>[0]['tone']
> = {
    tentatif: 'amber',
    terkonfirmasi: 'blue',
    menginap: 'teal',
    check_out: 'stone',
    batal: 'red',
    no_show: 'red',
};

export type Source = { value: string; label: string; ota: boolean };
