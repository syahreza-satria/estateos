const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
    minimumFractionDigits: 0,
});

/** Rupiah tanpa desimal, mis. "Rp 450.000". */
export function rupiah(value: number | string | null | undefined): string {
    const n = Number(value ?? 0);

    return rupiahFormatter.format(Number.isFinite(n) ? n : 0);
}

/** Hanya digit (untuk input uang/angka bulat). */
export function digitsOnly(value: string): string {
    return value.replace(/\D+/g, '');
}
