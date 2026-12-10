<?php

use App\Enums\PaymentMethod;
use App\Services\FolioService;
use App\Services\PaymentService;

beforeEach(function () {
    $this->mine = propertyWithRooms();
    $this->other = propertyWithRooms();
    $this->resepsionis = receptionist($this->mine);
    $this->owner = owner();
    openShift($this->other);

    $this->otherRes = inHouse(roomNumber($this->other, '101'), 2);
    $this->charge = app(FolioService::class)->addCharge($this->otherRes, $this->owner, 'Laundry', 30_000);
    $this->payment = app(PaymentService::class)->record($this->otherRes, $this->owner, PaymentMethod::Tunai, 100_000);

    $this->actingAs($this->resepsionis)->withSession(['current_property_id' => $this->mine->id]);
});

test('resepsionis tidak bisa membuka folio, kuitansi, atau bukti properti lain', function () {
    $this->get(route('reservations.show', $this->otherRes))->assertNotFound();
    $this->get(route('payments.receipt', $this->payment))->assertNotFound();
    $this->get(route('payments.proof', $this->payment))->assertNotFound();
});

test('resepsionis tidak bisa menambah biaya, diskon, pembayaran, atau check-out di properti lain', function () {
    $this->post(route('folio-items.store', $this->otherRes), ['type' => 'tambahan', 'description' => 'X', 'amount' => 1000])->assertNotFound();
    $this->post(route('payments.store', $this->otherRes), ['method' => 'tunai', 'amount' => 1000])->assertNotFound();
    $this->post(route('reservations.check-out', $this->otherRes))->assertNotFound();
    $this->post(route('reservations.check-in', $this->otherRes))->assertNotFound();
});

test('resepsionis tidak bisa mem-void atau menyetujui void di properti lain', function () {
    $this->post(route('folio-items.void', $this->charge), ['reason' => 'Coba'])->assertNotFound();
    $this->post(route('payments.void', $this->payment), ['reason' => 'Coba'])->assertNotFound();
    $this->post(route('payments.void-approve', $this->payment))->assertNotFound();

    expect($this->charge->fresh()->isVoided())->toBeFalse()->and($this->payment->fresh()->isVoided())->toBeFalse();
});

test('resepsionis di properti sendiri tidak bisa menyetujui diskon, void, atau piutang (hanya owner)', function () {
    $r = inHouse(roomNumber($this->mine, '101'), 2);
    $item = app(FolioService::class)->addDiscount($r, $this->resepsionis, 'Komplain', 100_000);

    $this->post(route('folio-items.approve', $item))->assertForbidden();
    $this->post(route('reservations.check-out', $r), ['accept_receivable' => 1])->assertForbidden();
    expect($item->fresh()->isPendingApproval())->toBeTrue();
});

test('halaman reservasi memuat folio lengkap dan antrean persetujuan hanya untuk owner', function () {
    $r = inHouse(roomNumber($this->mine, '101'), 2);
    app(FolioService::class)->addDiscount($r, $this->resepsionis, 'Komplain', 100_000);

    $this->get(route('reservations.show', $r))->assertInertia(fn ($page) => $page
        ->where('isOwner', false)
        ->where('folio.pending_discount_total', 100_000)
        ->has('folio.items', 1));

    $this->get(route('reservations.index'))->assertInertia(fn ($page) => $page->where('approvals', []));

    $this->actingAs($this->owner)->get(route('reservations.index'))
        ->assertInertia(fn ($page) => $page->has('approvals', 1));
});
