@php
    $rp = fn (int $n): string => number_format($n, 0, ',', '.');
    $d = fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('j M Y');
    $rows = [...$report['properties'], ['name' => 'TOTAL', ...$report['total']]];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $report['from'] }} – {{ $report['to'] }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1c1917; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 11px; margin: 14px 0 4px; }
        .muted { color: #57534e; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #d6d3d1; padding: 3px 4px; text-align: right; }
        th { background: #f5f5f4; }
        th:first-child, td:first-child, .left { text-align: left; }
        tr.total td { font-weight: bold; border-top: 1.5px solid #1c1917; }
        thead { display: table-header-group; }
    </style>
</head>
<body>
    <h1>Laporan EstateOS</h1>
    <div class="muted">{{ $d($report['from']) }} – {{ $d($report['to']) }} · nilai dalam Rupiah</div>

    <h2>Ringkasan per properti</h2>
    <table>
        <thead>
            <tr>
                <th>Properti</th><th>Kamar</th><th>Tambahan</th><th>Diskon</th><th>Pendapatan</th>
                <th>Uang diterima</th><th>Pengeluaran</th><th>Terjual/Tersedia</th><th>Okupansi</th><th>ADR</th><th>RevPAR</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr class="{{ $loop->last ? 'total' : '' }}">
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $rp($row['room']) }}</td>
                    <td>{{ $rp($row['extra']) }}</td>
                    <td>{{ $rp($row['discount']) }}</td>
                    <td>{{ $rp($row['revenue']) }}</td>
                    <td>{{ $rp($row['received']) }}</td>
                    <td>{{ $rp($row['expenses']) }}</td>
                    <td>{{ $row['sold'] }}/{{ $row['available'] }}</td>
                    <td>{{ number_format($row['occupancy'], 1, ',', '.') }}%</td>
                    <td>{{ $rp($row['adr']) }}</td>
                    <td>{{ $rp($row['revpar']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="muted">Pendapatan = nilai menginap per malam (setelah diskon). ADR dan RevPAR dihitung dari pendapatan kamar tanpa pajak dan service.</p>

    @if ($report['methods'])
        <h2>Uang diterima per metode</h2>
        <table style="width: 40%">
            @foreach ($report['methods'] as $method => $amount)
                <tr><td>{{ $method }}</td><td>{{ $rp($amount) }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Harian</h2>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Pendapatan</th><th>Uang diterima</th><th>Pengeluaran</th><th>Terjual/Tersedia</th><th>Okupansi</th><th>ADR</th><th>RevPAR</th></tr>
        </thead>
        <tbody>
            @foreach ($report['daily'] as $row)
                <tr>
                    <td>{{ $d($row['date']) }}</td>
                    <td>{{ $rp($row['revenue']) }}</td>
                    <td>{{ $rp($row['received']) }}</td>
                    <td>{{ $rp($row['expenses']) }}</td>
                    <td>{{ $row['sold'] }}/{{ $row['available'] }}</td>
                    <td>{{ number_format($row['occupancy'], 1, ',', '.') }}%</td>
                    <td>{{ $rp($row['adr']) }}</td>
                    <td>{{ $rp($row['revpar']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Void ({{ count($report['voids']) }})</h2>
    <table>
        <thead><tr><th>Waktu</th><th class="left">Properti</th><th class="left">Jenis</th><th class="left">Keterangan</th><th>Nominal</th><th class="left">Alasan</th><th class="left">Oleh</th></tr></thead>
        <tbody>
            @forelse ($report['voids'] as $v)
                <tr>
                    <td>{{ $v['at'] }}</td><td class="left">{{ $v['property'] }}</td><td class="left">{{ $v['kind'] }}</td>
                    <td class="left">{{ $v['description'] }}</td><td>{{ $rp($v['amount']) }}</td>
                    <td class="left">{{ $v['reason'] }}</td><td class="left">{{ $v['by'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="left">Tidak ada.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Piutang yang masih terbuka</h2>
    <table>
        <thead><tr><th>Reservasi</th><th class="left">Properti</th><th class="left">Tamu</th><th class="left">HP</th><th>Check-out</th><th>Sisa</th></tr></thead>
        <tbody>
            @forelse ($report['receivables'] as $p)
                <tr><td>#{{ $p['reservation_id'] }}</td><td class="left">{{ $p['property'] }}</td><td class="left">{{ $p['guest'] }}</td><td class="left">{{ $p['phone'] }}</td><td>{{ $p['checked_out'] }}</td><td>{{ $rp($p['amount']) }}</td></tr>
            @empty
                <tr><td colspan="6" class="left">Tidak ada.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Selisih kas saat tutup shift</h2>
    <table>
        <thead><tr><th>Ditutup</th><th class="left">Properti</th><th class="left">Oleh</th><th>Selisih</th><th class="left">Catatan</th></tr></thead>
        <tbody>
            @forelse ($report['shift_differences'] as $s)
                <tr><td>{{ $s['closed_at'] }}</td><td class="left">{{ $s['property'] }}</td><td class="left">{{ $s['by'] }}</td><td>{{ $rp($s['difference']) }}</td><td class="left">{{ $s['note'] }}</td></tr>
            @empty
                <tr><td colspan="5" class="left">Tidak ada.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
