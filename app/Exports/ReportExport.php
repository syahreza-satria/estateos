<?php

namespace App\Exports;

use Closure;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportExport implements Export, WithMultipleSheets
{
    private const HEADINGS = [
        'Pendapatan kamar', 'Biaya tambahan', 'Diskon', 'Total pendapatan', 'Kamar bersih (tanpa pajak & service)',
        'Service', 'Pajak', 'Uang diterima', 'Pengeluaran', 'Malam terjual', 'Malam tersedia', 'Okupansi %', 'ADR', 'RevPAR',
    ];

    private const KEYS = [
        'room', 'extra', 'discount', 'revenue', 'room_net', 'service', 'tax', 'received', 'expenses',
        'sold', 'available', 'occupancy', 'adr', 'revpar',
    ];

    /** @param  array<string, mixed>  $report  hasil ReportService::report() */
    public function __construct(private readonly array $report) {}

    /** @return list<SheetExport> */
    public function sheets(): array
    {
        $r = $this->report;
        $metrics = fn (array $row): array => array_map(fn (string $key) => $row[$key], self::KEYS);

        $summary = $this->rows($r['properties'], fn (array $row) => [$row['name'], ...$metrics($row)]);
        $summary[] = ['TOTAL', ...$metrics($r['total'])];

        $methods = [];
        foreach ($r['methods'] as $method => $amount) {
            $methods[] = [$method, $amount];
        }

        return [
            new SheetExport('Ringkasan', ['Properti', ...self::HEADINGS], $summary),
            new SheetExport('Harian', ['Tanggal', ...self::HEADINGS], $this->rows($r['daily'], fn (array $row) => [$row['date'], ...$metrics($row)])),
            new SheetExport('Metode bayar', ['Metode', 'Uang diterima'], $methods),
            new SheetExport('Void', ['Waktu', 'Properti', 'Jenis', 'Keterangan', 'Nominal', 'Alasan', 'Oleh'], $this->rows($r['voids'], fn (array $v) => [$v['at'], $v['property'], $v['kind'], $v['description'], $v['amount'], $v['reason'], $v['by']])),
            new SheetExport('Piutang', ['Reservasi', 'Properti', 'Tamu', 'HP', 'Check-out', 'Sisa'], $this->rows($r['receivables'], fn (array $p) => [$p['reservation_id'], $p['property'], $p['guest'], $p['phone'], $p['checked_out'], $p['amount']])),
            new SheetExport('Selisih kas', ['Shift', 'Properti', 'Ditutup', 'Oleh', 'Selisih', 'Catatan'], $this->rows($r['shift_differences'], fn (array $s) => [$s['shift_id'], $s['property'], $s['closed_at'], $s['by'], $s['difference'], $s['note']])),
        ];
    }

    /**
     * @param  array<array<string, mixed>>  $source
     * @param  Closure(array<string, mixed>): list<mixed>  $map
     * @return list<list<mixed>>
     */
    private function rows(array $source, Closure $map): array
    {
        return array_values(array_map($map, $source));
    }
}
