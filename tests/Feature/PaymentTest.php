<?php

use App\Enums\PaymentMethod;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Exceptions\FolioException;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\VoidService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $this->payments = app(PaymentService::class);
    $this->owner = owner();
    openShift($this->property);
    $this->r = book(roomNumber($this->property, '101'), inDays(1), inDays(3)); // 600.000
});

test('pembayaran pertama (DP) otomatis mengonfirmasi reservasi tentatif', function () {
    $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);

    expect($this->r->fresh()->status)->toBe(ReservationStatus::Terkonfirmasi);
});

test('pembayaran tidak boleh melebihi sisa tagihan atau nol', function () {
    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 600_001))->toThrow(FolioException::class)
        ->and(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 0))->toThrow(FolioException::class);

    expect(Payment::withoutGlobalScopes()->count())->toBe(0);
});

test('tagihan lunas tidak menerima pembayaran lagi', function () {
    $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 600_000);

    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 1))->toThrow(FolioException::class, 'lunas');
});

test('transfer wajib bank; prabayar OTA hanya untuk reservasi OTA', function () {
    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Transfer, 100_000))->toThrow(FolioException::class, 'bank')
        ->and(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::OtaPrepaid, 100_000))->toThrow(FolioException::class, 'OTA');

    $ota = app(BookingService::class)->create(
        $this->property,
        ['name' => 'Tamu OTA'],
        [['room_id' => roomNumber($this->property, '102')->id, 'check_in' => inDays(1), 'check_out' => inDays(2)]],
        ['source' => ReservationSource::Traveloka, 'ota_ref' => 'TV123'],
    );

    $this->payments->record($ota, $this->owner, PaymentMethod::OtaPrepaid, 300_000);

    expect($ota->fresh()->status)->toBe(ReservationStatus::Terkonfirmasi);
});

test('reservasi batal atau no-show tidak menerima pembayaran', function () {
    app(BookingService::class)->transition($this->r, ReservationStatus::Batal);

    expect(fn () => $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000))->toThrow(FolioException::class);
});

test('nomor kuitansi berurutan tanpa celah dan terpisah per properti', function () {
    $other = propertyWithRooms();
    $other->update(['tax_percent' => 0, 'service_percent' => 0]);
    $r2 = book(roomNumber($other, '101'), inDays(1), inDays(3));
    openShift($other);

    $a = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);
    $b = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);
    $c = $this->payments->record($r2, $this->owner, PaymentMethod::Tunai, 100_000);
    $d = $this->payments->record($this->r, $this->owner, PaymentMethod::Qris, 100_000);

    expect([$a->receipt_no, $b->receipt_no, $d->receipt_no])->toBe([1, 2, 3])
        ->and($c->receipt_no)->toBe(1)
        ->and($a->receiptNumber())->toBe(sprintf('KW-%03d-000001', $this->property->id));
});

test('pembayaran yang gagal tidak menghabiskan nomor kuitansi', function () {
    try {
        $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 9_999_999);
    } catch (FolioException) {
    }

    $ok = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);

    expect($ok->receipt_no)->toBe(1);
});

test('kuitansi PDF dapat dibuka dan diunduh, juga setelah di-void', function () {
    $p = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);
    $this->actingAs($this->owner)->withSession(['current_property_id' => $this->property->id]);

    $res = $this->get(route('payments.receipt', $p))->assertOk();
    expect($res->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($res->getContent(), 0, 4))->toBe('%PDF');

    app(VoidService::class)->void($p, $this->owner, 'Salah catat');

    $this->get(route('payments.receipt', ['payment' => $p, 'download' => 1]))->assertOk()
        ->assertHeader('content-disposition');
});

test('tidak ada rute hapus untuk folio dan pembayaran', function () {
    $p = $this->payments->record($this->r, $this->owner, PaymentMethod::Tunai, 100_000);
    $this->actingAs($this->owner);

    $this->delete("/payments/{$p->id}")->assertStatus(404);
    $this->delete('/folio-items/1')->assertStatus(404);
    expect(collect(app('router')->getRoutes()->getRoutes())->filter(
        fn ($route) => in_array('DELETE', $route->methods(), true) && (str_contains($route->uri(), 'payments') || str_contains($route->uri(), 'folio'))
    ))->toHaveCount(0);
});

test('bukti transfer tersimpan privat dan hanya dapat dibuka user yang berhak', function () {
    Storage::fake('local');
    $this->actingAs($this->owner)->withSession(['current_property_id' => $this->property->id]);

    $this->post(route('payments.store', $this->r), [
        'method' => 'transfer', 'amount' => 100_000, 'bank' => 'BCA',
        'proof' => UploadedFile::fake()->image('bukti.png'),
    ])->assertSessionHasNoErrors();

    $payment = Payment::withoutGlobalScopes()->firstOrFail();
    expect($payment->proof_path)->toStartWith("proofs/{$this->property->id}/")->and($payment->bank)->toBe('BCA');
    Storage::disk('local')->assertExists($payment->proof_path);

    $this->get(route('payments.proof', $payment))->assertOk();

    $outsider = receptionist(propertyWithRooms());
    $this->actingAs($outsider)->get(route('payments.proof', $payment))->assertNotFound();
});

test('bukti pembayaran menolak berkas selain gambar atau PDF', function () {
    $this->actingAs($this->owner)->withSession(['current_property_id' => $this->property->id]);

    $this->post(route('payments.store', $this->r), [
        'method' => 'transfer', 'amount' => 100_000, 'bank' => 'BCA',
        'proof' => UploadedFile::fake()->create('virus.exe', 10),
    ])->assertSessionHasErrors('proof');

    expect(Payment::withoutGlobalScopes()->count())->toBe(0);
});
