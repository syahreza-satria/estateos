<?php

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\CheckoutNeedsApproval;
use App\Exceptions\FolioException;
use App\Exceptions\InvalidStatusTransition;
use App\Models\FolioItem;
use App\Models\Reservation;
use App\Services\BookingService;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\StayService;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $this->room = roomNumber($this->property, '101');
    $this->stays = app(StayService::class);
    $this->payments = app(PaymentService::class);
    $this->owner = owner();
    openShift($this->property);
    $this->resepsionis = receptionist($this->property);
});

test('check-in mengubah status, kamar menjadi terisi, dan mencatat waktu', function () {
    $r = confirmedStay($this->room, inDays(0), inDays(2));

    $this->stays->checkIn($r, $this->resepsionis);

    expect($r->fresh()->status)->toBe(ReservationStatus::Menginap)
        ->and($r->fresh()->checked_in_at)->not->toBeNull()
        ->and($this->room->fresh()->status)->toBe(RoomStatus::Terisi);
});

test('reservasi tentatif belum bisa check-in sebelum ada pembayaran', function () {
    $r = book($this->room, inDays(0), inDays(2));

    expect(fn () => $this->stays->checkIn($r, $this->resepsionis))->toThrow(InvalidStatusTransition::class);
});

test('check-in sebelum tanggalnya ditolak', function () {
    $r = confirmedStay($this->room, inDays(2), inDays(4));

    expect(fn () => $this->stays->checkIn($r, $this->resepsionis))->toThrow(FolioException::class, 'belum bisa');
    expect($r->fresh()->status)->toBe(ReservationStatus::Terkonfirmasi);
});

test('check-in ditolak jika kamar belum siap (masih terisi atau perbaikan)', function () {
    $r = confirmedStay($this->room, inDays(0), inDays(2));

    foreach ([RoomStatus::Terisi, RoomStatus::Perbaikan] as $status) {
        $this->room->update(['status' => $status]);
        expect(fn () => $this->stays->checkIn($r, $this->resepsionis))->toThrow(FolioException::class, 'belum bisa dipakai');
    }

    expect(FolioItem::withoutGlobalScopes()->count())->toBe(0);
});

test('check-out lunas: status check_out dan kamar kembali siap', function () {
    $r = inHouse($this->room, 2);
    $this->payments->record($r, $this->owner, PaymentMethod::Tunai, 600_000);

    $this->stays->checkOut($r, $this->resepsionis);

    expect($r->fresh()->status)->toBe(ReservationStatus::CheckOut)
        ->and($r->fresh()->receivable_amount)->toBe(0)
        ->and($this->room->fresh()->status)->toBe(RoomStatus::Siap);
});

test('check-out belum lunas ditolak untuk resepsionis dan tidak mengubah apa pun', function () {
    $r = inHouse($this->room, 3);
    $this->payments->record($r, $this->owner, PaymentMethod::Tunai, 100_000); // malam pertama 300.000: sisa 200.000

    expect(fn () => $this->stays->checkOut($r, $this->resepsionis))->toThrow(CheckoutNeedsApproval::class)
        ->and(fn () => $this->stays->checkOut($r, $this->resepsionis, acceptReceivable: true))->toThrow(CheckoutNeedsApproval::class);

    expect($r->fresh()->status)->toBe(ReservationStatus::Menginap)
        ->and($this->room->fresh()->status)->toBe(RoomStatus::Terisi);
});

test('owner check-out belum lunas: sisa menjadi piutang; tanpa persetujuan tetap ditolak', function () {
    $r = inHouse($this->room, 3); // check-out hari ini: hanya 1 malam (300.000) yang ditagih
    $this->payments->record($r, $this->owner, PaymentMethod::Tunai, 100_000);

    expect(fn () => $this->stays->checkOut($r, $this->owner))->toThrow(CheckoutNeedsApproval::class);

    $this->stays->checkOut($r, $this->owner, acceptReceivable: true);

    $fresh = $r->fresh();
    expect($fresh->status)->toBe(ReservationStatus::CheckOut)
        ->and($fresh->receivable_amount)->toBe(200_000)
        ->and($fresh->receivable_approved_by)->toBe($this->owner->id);
});

test('resepsionis dapat meminta persetujuan owner lalu owner menyetujui', function () {
    $r = inHouse($this->room, 2);
    $this->stays->requestCheckoutApproval($r, $this->resepsionis);

    expect($r->fresh()->checkout_requested_at)->not->toBeNull();

    $this->stays->checkOut($r, $this->owner, acceptReceivable: true);

    expect($r->fresh()->checkout_requested_at)->toBeNull()->and($r->fresh()->receivable_amount)->toBe(300_000); // 1 malam terpakai, belum dibayar
});

test('check-out hari ini setelah menginap 1 malam: malam berikutnya tidak ditagih dan kamar dibebaskan', function () {
    $r = inHouse($this->room, 4);
    $this->payments->record($r, $this->owner, PaymentMethod::Tunai, 300_000); // tepat 1 malam

    $this->stays->checkOut($r, $this->resepsionis);

    $s = app(FolioService::class)->summary($r->fresh());
    $voided = FolioItem::withoutGlobalScopes()->where('reservation_id', $r->id)->where('type', 'kamar')->whereNotNull('voided_at');

    expect($s['total'])->toBe(300_000)->and($s['balance'])->toBe(0)
        ->and($voided->count())->toBe(3)
        ->and($voided->first()->void_reason)->toContain('Check-out lebih awal')
        ->and($r->fresh()->roomStays->first()->check_out->toDateString())->toBe(inDays(1)->toDateString());

    // Kamar kembali bisa dipesan untuk malam yang dilepas.
    expect(fn () => book($this->room, inDays(1), inDays(3), 'Tamu Baru'))->not->toThrow(Throwable::class);
});

test('status selain menginap tidak bisa check-out; check-in dua kali ditolak', function () {
    $r = confirmedStay($this->room, inDays(0), inDays(1));

    expect(fn () => $this->stays->checkOut($r, $this->owner))->toThrow(InvalidStatusTransition::class);

    $this->stays->checkIn($r, $this->owner);

    expect(fn () => $this->stays->checkIn($r->fresh(), $this->owner))->toThrow(InvalidStatusTransition::class);
});

test('reservasi yang sedang menginap tidak bisa dibatalkan atau dijadwal ulang', function () {
    $r = inHouse($this->room, 2);

    expect(fn () => app(BookingService::class)->transition($r, ReservationStatus::Batal))->toThrow(InvalidStatusTransition::class)
        ->and(fn () => app(BookingService::class)->reschedule($r->roomStays->first(), $this->room, inDays(0), inDays(5)))->toThrow(InvalidStatusTransition::class);
});

test('lewat HTTP: check-out belum lunas menampilkan pesan, owner dengan persetujuan berhasil', function () {
    $r = inHouse($this->room, 2);
    $this->withSession(['current_property_id' => $this->property->id]);

    $this->actingAs($this->resepsionis)->post(route('reservations.check-out', $r))->assertSessionHas('error');
    $this->actingAs($this->resepsionis)->post(route('reservations.check-out', $r), ['accept_receivable' => 1])->assertForbidden();
    expect($r->fresh()->status)->toBe(ReservationStatus::Menginap);

    $this->actingAs($this->owner)->post(route('reservations.check-out', $r), ['accept_receivable' => 1])->assertSessionHas('success');
    expect(Reservation::withoutGlobalScopes()->find($r->id)->status)->toBe(ReservationStatus::CheckOut);
});
