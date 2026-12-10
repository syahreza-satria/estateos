<?php

use App\Enums\DepositMethod;
use App\Enums\PaymentMethod;
use App\Exceptions\FolioException;
use App\Models\CashDeposit;
use App\Models\Payment;
use App\Models\Shift;
use App\Services\PaymentService;
use App\Services\ShiftService;
use App\Services\VoidService;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $this->owner = owner();
    $this->resepsionis = receptionist($this->property);
    $this->shifts = app(ShiftService::class);
    $this->payments = app(PaymentService::class);
    $this->r = book(roomNumber($this->property, '101'), inDays(1), inDays(3)); // 600.000
});

function expectedCash(Shift $shift): int
{
    return app(ShiftService::class)->summary($shift->fresh())['expected'];
}

test('pembayaran apa pun ditolak tanpa shift terbuka dan tidak menghabiskan nomor kuitansi', function () {
    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000))->toThrow(FolioException::class, 'shift')
        ->and(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Qris, 100_000))->toThrow(FolioException::class, 'shift');
    expect(Payment::withoutGlobalScopes()->count())->toBe(0)
        ->and($this->r->fresh()->status->value)->toBe('tentatif');

    $shift = openShift($this->property);
    $p = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);

    expect($p->shift_id)->toBe($shift->id)->and($p->receipt_no)->toBe(1);
});

test('shift properti lain tidak bisa dipakai menerima pembayaran', function () {
    openShift(propertyWithRooms());

    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 1000))->toThrow(FolioException::class, 'shift');
});

test('hanya satu shift terbuka per properti; setelah ditutup bisa dibuka lagi', function () {
    $first = openShift($this->property, 500_000);

    expect(fn () => openShift($this->property))->toThrow(FolioException::class, 'Sudah ada shift');

    $this->shifts->close($first, $this->resepsionis, 500_000);

    expect(openShift($this->property)->id)->not->toBe($first->id);
});

test('expected_cash = modal + tunai masuk - tunai keluar; non-tunai tidak masuk laci', function () {
    $shift = openShift($this->property, 500_000);
    $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Tunai, 200_000);
    $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Qris, 100_000);
    $this->shifts->addExpense($shift, $this->resepsionis, 50_000, 'Beli galon');
    $this->shifts->addDeposit($shift, $this->resepsionis, 300_000, DepositMethod::Tunai, 'Pak Owner');

    $s = $this->shifts->summary($shift);

    expect($s['expected'])->toBe(350_000) // 500 + 200 - 50 - 300
        ->and($s['noncash'])->toBe(['qris' => 100_000]);

    $closed = $this->shifts->close($shift, $this->resepsionis, 350_000);

    expect($closed->expected_cash)->toBe(350_000)->and($closed->difference)->toBe(0)->and($closed->open_flag)->toBeNull();
});

test('selisih kas wajib disertai catatan', function (int $counted, int $difference) {
    $shift = openShift($this->property, 500_000);

    expect(fn () => $this->shifts->close($shift, $this->resepsionis, $counted))->toThrow(FolioException::class, 'Catatan wajib')
        ->and(fn () => $this->shifts->close($shift, $this->resepsionis, $counted, '   '))->toThrow(FolioException::class);
    expect($shift->fresh()->isOpen())->toBeTrue();

    $closed = $this->shifts->close($shift, $this->resepsionis, $counted, 'Salah kembalian');

    expect($closed->difference)->toBe($difference)->and($closed->note)->toBe('Salah kembalian');
})->with([
    'kurang' => [490_000, -10_000],
    'lebih' => [505_000, 5_000],
]);

test('shift yang sudah ditutup tidak bisa ditutup lagi atau menerima pergerakan kas', function () {
    $shift = openShift($this->property, 100_000);
    $this->shifts->close($shift, $this->resepsionis, 100_000);

    expect(fn () => $this->shifts->close($shift, $this->resepsionis, 100_000))->toThrow(FolioException::class)
        ->and(fn () => $this->shifts->addExpense($shift, $this->resepsionis, 1000, 'X'))->toThrow(FolioException::class)
        ->and(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 1000))->toThrow(FolioException::class);
});

test('pengeluaran dan setoran tidak boleh melebihi kas di laci', function () {
    $shift = openShift($this->property, 100_000);

    expect(fn () => $this->shifts->addExpense($shift, $this->resepsionis, 100_001, 'Terlalu besar'))->toThrow(FolioException::class, 'melebihi kas')
        ->and(fn () => $this->shifts->addDeposit($shift, $this->resepsionis, 100_001, DepositMethod::Transfer, 'Bank'))->toThrow(FolioException::class);
});

test('void pembayaran tunai dari shift lama menjadi tunai keluar di shift berjalan', function () {
    $old = openShift($this->property, 0);
    $p = $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Tunai, 200_000);
    $this->shifts->close($old, $this->resepsionis, 200_000);
    $new = openShift($this->property, 200_000);

    app(VoidService::class)->void($p, $this->owner, 'Tamu batal, uang dikembalikan');

    expect($p->fresh()->void_shift_id)->toBe($new->id)
        ->and(expectedCash($old))->toBe(200_000) // shift tertutup tidak berubah
        ->and($old->fresh()->expected_cash)->toBe(200_000)
        ->and(expectedCash($new))->toBe(0)
        ->and($this->shifts->summary($new)['refunds'])->toBe(200_000);
});

test('void pembayaran tunai ditolak jika tidak ada shift terbuka; non-tunai tidak butuh shift', function () {
    $shift = openShift($this->property, 0);
    $cash = $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Tunai, 100_000);
    $qris = $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Qris, 100_000);
    $this->shifts->close($shift, $this->resepsionis, 100_000);

    expect(fn () => app(VoidService::class)->void($cash, $this->owner, 'Salah'))->toThrow(FolioException::class, 'shift');
    expect($cash->fresh()->isVoided())->toBeFalse();

    app(VoidService::class)->void($qris, $this->owner, 'Salah');
    expect($qris->fresh()->isVoided())->toBeTrue()->and($qris->fresh()->void_shift_id)->toBeNull();
});

test('void pembayaran di shift yang sama saling meniadakan', function () {
    $shift = openShift($this->property, 100_000);
    $p = $this->payments->record($this->r, $this->resepsionis, PaymentMethod::Tunai, 200_000);

    app(VoidService::class)->void($p, $this->owner, 'Salah ketik');

    expect(expectedCash($shift))->toBe(100_000);
});

test('void pengeluaran dan setoran mengembalikan kas di shift berjalan lewat persetujuan owner', function () {
    $old = openShift($this->property, 500_000);
    $expense = $this->shifts->addExpense($old, $this->resepsionis, 50_000, 'Dobel catat');
    $deposit = $this->shifts->addDeposit($old, $this->resepsionis, 100_000, DepositMethod::Tunai, 'Pak Owner');
    $this->shifts->close($old, $this->resepsionis, 350_000);
    $new = openShift($this->property, 350_000);

    $voids = app(VoidService::class);
    $voids->request($expense, $this->resepsionis, 'Dobel catat');
    expect(expectedCash($new))->toBe(350_000);
    $voids->approve($expense, $this->owner);
    $voids->void($deposit, $this->owner, 'Batal disetor');

    expect(expectedCash($new))->toBe(500_000)->and($old->fresh()->expected_cash)->toBe(350_000);
});

test('setoran dikonfirmasi owner sekali saja dan tidak bisa di-void sesudahnya', function () {
    $shift = openShift($this->property, 500_000);
    $deposit = $this->shifts->addDeposit($shift, $this->resepsionis, 300_000, DepositMethod::Transfer, 'BCA');

    expect(fn () => $this->shifts->confirmDeposit($deposit, $this->resepsionis))->toThrow(FolioException::class);

    $this->shifts->confirmDeposit($deposit, $this->owner);

    expect(CashDeposit::withoutGlobalScopes()->find($deposit->id)->received_by)->toBe($this->owner->id)
        ->and(fn () => $this->shifts->confirmDeposit($deposit, $this->owner))->toThrow(FolioException::class)
        ->and(fn () => app(VoidService::class)->void($deposit, $this->owner, 'Coba'))->toThrow(FolioException::class, 'sudah diterima');
});

test('lewat HTTP: resepsionis membuka, mencatat, dan menutup shift; owner mengonfirmasi setoran', function () {
    $this->actingAs($this->resepsionis)->withSession(['current_property_id' => $this->property->id]);

    $this->post(route('shifts.store'), ['opening_cash' => 500_000])->assertSessionHas('success');
    $shift = Shift::withoutGlobalScopes()->firstOrFail();
    $this->post(route('cash-expenses.store', $shift), ['amount' => 20_000, 'description' => 'Galon'])->assertSessionHas('success');
    $this->post(route('cash-deposits.store', $shift), ['amount' => 100_000, 'method' => 'tunai', 'recipient' => 'Pak Owner'])->assertSessionHas('success');
    $deposit = CashDeposit::withoutGlobalScopes()->firstOrFail();

    $this->post(route('cash-deposits.confirm', $deposit))->assertForbidden();
    $this->post(route('shifts.close', $shift), ['counted_cash' => 370_000])->assertSessionHasErrors('note');
    $this->post(route('shifts.close', $shift), ['counted_cash' => 380_000])->assertRedirect(route('shifts.show', $shift));

    $this->get(route('shifts.index'))->assertInertia(fn ($page) => $page
        ->component('shifts/index')->where('current', null)->where('suggestedOpening', 380_000)->has('history', 1)->where('pending', []));
    $this->get(route('shifts.show', $shift))->assertInertia(fn ($page) => $page->component('shifts/show')->where('shift.summary.expected', 380_000));

    $this->actingAs($this->owner)->get(route('shifts.index'))->assertInertia(fn ($page) => $page->has('pending', 1));
    $this->post(route('cash-deposits.confirm', $deposit))->assertSessionHas('success');
});

test('resepsionis tidak bisa melihat atau mengubah kas properti lain', function () {
    $other = propertyWithRooms();
    $shift = openShift($other, 500_000);
    $expense = $this->shifts->addExpense($shift, $this->owner, 1000, 'X');
    $deposit = $this->shifts->addDeposit($shift, $this->owner, 1000, DepositMethod::Tunai, 'Y');
    $this->actingAs($this->resepsionis)->withSession(['current_property_id' => $this->property->id]);

    $this->get(route('shifts.show', $shift))->assertNotFound();
    $this->post(route('shifts.close', $shift), ['counted_cash' => 0])->assertNotFound();
    $this->post(route('cash-expenses.store', $shift), ['amount' => 1, 'description' => 'Z'])->assertNotFound();
    $this->post(route('cash-deposits.store', $shift), ['amount' => 1, 'method' => 'tunai', 'recipient' => 'Z'])->assertNotFound();
    $this->post(route('cash-expenses.void', $expense), ['reason' => 'Coba'])->assertNotFound();
    $this->post(route('cash-deposits.void', $deposit), ['reason' => 'Coba'])->assertNotFound();
    expect(Shift::withoutGlobalScopes()->find($shift->id)->isOpen())->toBeTrue();
});

test('tidak ada rute hapus untuk shift dan kas', function () {
    expect(collect(app('router')->getRoutes()->getRoutes())->filter(
        fn ($route) => in_array('DELETE', $route->methods(), true) && preg_match('/shifts|cash/', $route->uri())
    ))->toHaveCount(0);
});
