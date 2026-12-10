@php
    $rp = fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $d = fn ($date): string => \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('j F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $payment->receiptNumber() }}</title>
    <style>
        @page { margin: 28mm 20mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1917; }
        h1 { font-size: 20px; margin: 0 0 2px; }
        .muted { color: #57534e; }
        .head { border-bottom: 2px solid #1c1917; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 5px 0; vertical-align: top; text-align: left; }
        .box td, .box th { border-bottom: 1px solid #d6d3d1; }
        .right { text-align: right; }
        .amount { font-size: 22px; font-weight: bold; margin: 14px 0; padding: 10px 12px; border: 2px solid #1c1917; }
        .void { color: #b91c1c; font-weight: bold; font-size: 16px; border: 2px solid #b91c1c; padding: 6px 10px; margin-bottom: 12px; }
        .sign td { padding-top: 60px; text-align: center; width: 50%; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $property->name }}</h1>
        <div class="muted">{{ $property->address }}</div>
    </div>

    @if ($payment->isVoided())
        <div class="void">VOID — {{ $payment->void_reason }} ({{ $payment->voided_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }})</div>
    @endif

    <table>
        <tr>
            <td><strong style="font-size:14px">KUITANSI</strong><br>No. {{ $payment->receiptNumber() }}</td>
            <td class="right">{{ $payment->created_at?->timezone(config('app.timezone'))->translatedFormat('j F Y, H:i') }}</td>
        </tr>
    </table>

    <table style="margin-top:12px">
        <tr><td style="width:32%" class="muted">Telah diterima dari</td><td>{{ $reservation->guest->name }}</td></tr>
        <tr><td class="muted">Reservasi</td><td>#{{ $reservation->id }}{{ $reservation->ota_ref ? ' · Ref OTA '.$reservation->ota_ref : '' }}</td></tr>
        @foreach ($reservation->roomStays->where('is_active', true) as $stay)
            <tr>
                <td class="muted">{{ $loop->first ? 'Kamar' : '' }}</td>
                <td>{{ $stay->room->number }} · {{ $d($stay->check_in) }} – {{ $d($stay->check_out) }} ({{ $stay->nightsCount() }} malam)</td>
            </tr>
        @endforeach
        <tr>
            <td class="muted">Metode</td>
            <td>{{ $payment->method->label() }}{{ $payment->bank ? ' · '.$payment->bank : '' }}</td>
        </tr>
    </table>

    <div class="amount">{{ $rp($payment->amount) }}</div>

    <table class="box">
        <tr><th>Ringkasan tagihan</th><th class="right"></th></tr>
        <tr><td>Kamar</td><td class="right">{{ $rp($summary['room_total']) }}</td></tr>
        @if ($summary['extra_total'] > 0)
            <tr><td>Biaya tambahan</td><td class="right">{{ $rp($summary['extra_total']) }}</td></tr>
        @endif
        @if ($summary['discount_total'] > 0)
            <tr><td>Diskon</td><td class="right">− {{ $rp($summary['discount_total']) }}</td></tr>
        @endif
        @if ($summary['service'] > 0)
            <tr><td>Service charge</td><td class="right">{{ $rp($summary['service']) }}</td></tr>
        @endif
        @if ($summary['tax'] > 0)
            <tr><td>Pajak{{ $summary['tax_included'] ? ' (sudah termasuk harga)' : '' }}</td><td class="right">{{ $rp($summary['tax']) }}</td></tr>
        @endif
        <tr><td><strong>Total tagihan</strong></td><td class="right"><strong>{{ $rp($summary['total']) }}</strong></td></tr>
        <tr><td>Total dibayar</td><td class="right">{{ $rp($summary['paid']) }}</td></tr>
        <tr><td><strong>Sisa tagihan</strong></td><td class="right"><strong>{{ $rp(max(0, $summary['balance'])) }}</strong></td></tr>
    </table>

    <table class="sign">
        <tr>
            <td>Tamu</td>
            <td>Penerima<br><br><br>{{ $payment->receiver?->name }}</td>
        </tr>
    </table>
</body>
</html>
