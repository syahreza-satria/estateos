<?php

use App\Enums\DepositMethod;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Exports\ReportExport;
use App\Exports\SheetExport;
use App\Models\Property;
use App\Models\Room;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\ShiftService;
use App\Services\StayService;
use App\Services\VoidService;
use App\Support\Money;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->property = propertyWithRooms(4); // 4 kamar @300.000
    $this->property->update(['tax_percent' => 10, 'service_percent' => 5, 'price_includes_tax' => true]);
    $this->owner = owner();
    $this->shift = openShift($this->property, 100_000);
});

function reportToday(Property ...$properties): array
{
    return app(ReportService::class)->report(new Collection($properties), inDays(0), inDays(0));
}

test('okupansi, ADR, dan RevPAR: kamar perbaikan tidak dihitung tersedia, pajak dan service dikeluarkan', function () {
    roomNumber($this->property, '104')->update(['status' => RoomStatus::Perbaikan]);
    inHouse(roomNumber($this->property, '101'), 2);

    $t = reportToday($this->property)['total'];
    $net = 300_000 - Money::taxInside(300_000, 1000); // 272.727

    expect($t['available'])->toBe(3)
        ->and($t['sold'])->toBe(1)
        ->and($t['occupancy'])->toBe(33.3)
        ->and($t['room_net'])->toBe($net)
        ->and($t['adr'])->toBe($net)
        ->and($t['revpar'])->toBe((int) round($net / 3))
        ->and($t['revenue'])->toBe(300_000); // pendapatan = harga apa adanya, malam ini saja
});

test('diskon mengurangi pendapatan kamar secara proporsional per malam', function () {
    $r = inHouse(roomNumber($this->property, '101'), 3);
    app(FolioService::class)->addDiscount($r, $this->owner, 'Langganan', 90_000);

    $t = reportToday($this->property)['total'];

    expect($t['discount'])->toBe(30_000)->and($t['room'])->toBe(270_000)
        ->and($t['adr'])->toBe(270_000 - Money::taxInside(270_000, 1000));
});

test('diskon yang menunggu persetujuan belum mengurangi pendapatan; biaya tambahan masuk pendapatan', function () {
    $r = inHouse(roomNumber($this->property, '101'), 1);
    app(FolioService::class)->addCharge($r, $this->owner, 'Laundry', 50_000);
    app(FolioService::class)->addDiscount($r, receptionist($this->property), 'Besar', 100_000);

    $t = reportToday($this->property)['total'];

    expect($t['extra'])->toBe(50_000)->and($t['revenue'])->toBe(350_000)->and($t['discount'])->toBe(0)
        ->and($t['room_net'])->toBe(300_000 - Money::taxInside(300_000, 1000)); // tambahan tidak masuk ADR
});

test('uang diterima terpisah dari pendapatan: DP untuk menginap nanti hanya masuk uang diterima', function () {
    $r = book(roomNumber($this->property, '101'), inDays(7), inDays(8));
    app(PaymentService::class)->record($r, $this->owner, PaymentMethod::Tunai, 100_000);

    $report = reportToday($this->property);

    expect($report['total']['received'])->toBe(100_000)
        ->and($report['total']['revenue'])->toBe(0)
        ->and($report['methods'])->toBe(['Tunai' => 100_000]);
});

test('void mengurangi pada tanggal void dan tetap muncul di laporan', function () {
    $r = book(roomNumber($this->property, '101'), inDays(7), inDays(8));
    $payment = app(PaymentService::class)->record($r, $this->owner, PaymentMethod::Tunai, 100_000);
    $expense = app(ShiftService::class)->addExpense($this->shift, $this->owner, 20_000, 'Galon');
    app(VoidService::class)->void($payment, $this->owner, 'Salah catat');
    app(VoidService::class)->void($expense, $this->owner, 'Dobel');

    $report = reportToday($this->property);

    expect($report['total']['received'])->toBe(0)
        ->and($report['total']['expenses'])->toBe(0)
        ->and($report['voids'])->toHaveCount(2)
        ->and(collect($report['voids'])->pluck('reason')->all())->toContain('Salah catat', 'Dobel');
});

test('mengubah status kamar atau tarif pajak hari ini tidak mengubah laporan dan folio lama', function () {
    $room = roomNumber($this->property, '104');
    Room::withoutGlobalScopes()->where('property_id', $this->property->id)->get()
        ->each(fn (Room $r) => $r->forceFill(['created_at' => now()->subDays(10)])->save());

    $r = inHouse(roomNumber($this->property, '101'), 1);
    $before = app(FolioService::class)->summary($r);
    $this->property->update(['tax_percent' => 20, 'service_percent' => 0]);
    $room->update(['status' => RoomStatus::Perbaikan]);

    $after = app(FolioService::class)->summary($r->fresh());
    $report = app(ReportService::class)->report(new Collection([$this->property->fresh()]), inDays(-1), inDays(0));

    expect($after['total'])->toBe($before['total'])
        ->and($report['daily'][0]['available'])->toBe(4) // kemarin belum perbaikan
        ->and($report['daily'][1]['available'])->toBe(3)
        ->and($report['daily'][1]['room_net'])->toBe(300_000 - Money::taxInside(300_000, 1000));

    $room->update(['status' => RoomStatus::Siap]);
    expect(reportToday($this->property)['total']['available'])->toBe(4);
});

test('check-out tidak menghapus status perbaikan pada kamar', function () {
    $r = inHouse(roomNumber($this->property, '101'), 1);
    roomNumber($this->property, '101')->update(['status' => RoomStatus::Perbaikan]);

    app(StayService::class)->checkOut($r, $this->owner, acceptReceivable: true);

    expect(roomNumber($this->property, '101')->status)->toBe(RoomStatus::Perbaikan);
});

test('piutang dan selisih kas muncul di laporan', function () {
    $r = inHouse(roomNumber($this->property, '101'), 1);
    app(StayService::class)->checkOut($r, $this->owner, acceptReceivable: true);
    app(ShiftService::class)->close($this->shift, $this->owner, 90_000, 'Kurang kembalian');

    $report = reportToday($this->property);

    expect($report['receivables'])->toHaveCount(1)
        ->and($report['receivables'][0]['amount'])->toBeGreaterThan(0)
        ->and($report['shift_differences'][0]['difference'])->toBe(-10_000);
});

test('dashboard owner: okupansi, kamar, kedatangan, pendapatan, dan tunai belum disetor semua properti', function () {
    $other = propertyWithRooms(2);
    $r = inHouse(roomNumber($this->property, '101'), 1);
    confirmedStay(roomNumber($other, '101'), inDays(0), inDays(1));
    app(PaymentService::class)->record($r, $this->owner, PaymentMethod::Tunai, 200_000);
    app(ShiftService::class)->addDeposit($this->shift, $this->owner, 150_000, DepositMethod::Tunai, 'Owner');

    $this->actingAs($this->owner)->get(route('home'))->assertInertia(fn ($page) => $page
        ->component('dashboard')
        ->has('properties', 2)
        ->where('total.occupied', 1)
        ->where('total.empty', 5)
        ->where('total.check_ins.done', 1)
        ->where('total.check_ins.total', 2)
        ->where('total.revenue', 300_000)
        ->where('total.received', 200_000)
        ->where('total.drawer', 150_000) // 100.000 + 200.000 - 150.000
        ->where('total.unconfirmed', 150_000)
        ->where('total.undeposited', 300_000)
        ->where('pending.cash', 1));
});

test('laporan hanya untuk owner', function () {
    $this->actingAs(receptionist($this->property));

    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('reports.excel'))->assertForbidden();
    $this->get(route('reports.pdf'))->assertForbidden();
});

test('laporan menolak tanggal mendatang dan rentang terbalik', function () {
    $this->actingAs($this->owner);

    $this->get(route('reports.index', ['to' => inDays(1)->toDateString()]))->assertSessionHasErrors('to');
    $this->get(route('reports.index', ['from' => inDays(0)->toDateString(), 'to' => inDays(-1)->toDateString()]))->assertSessionHasErrors('to');
});

test('halaman laporan dan ekspor Excel serta PDF', function () {
    $this->actingAs($this->owner);

    $this->get(route('reports.index', ['property' => $this->property->id]))->assertInertia(fn ($page) => $page
        ->component('reports/index')->has('report.properties', 1));

    $pdf = $this->get(route('reports.pdf'))->assertOk();
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');

    $xlsx = Excel::raw(new ReportExport(reportToday($this->property)), Maatwebsite\Excel\Excel::XLSX);
    expect(substr($xlsx, 0, 2))->toBe('PK');

    $this->get(route('reports.excel'))->assertOk()->assertDownload();
});

test('teks yang menyerupai rumus tidak dieksekusi di Excel', function () {
    $sheet = new SheetExport('X', ['A', 'B'], [['=HYPERLINK("x")', -5000]]);

    expect($sheet->array()[0])->toBe(['\'=HYPERLINK("x")', -5000]);
});
