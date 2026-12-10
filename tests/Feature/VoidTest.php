<?php

use App\Enums\PaymentMethod;
use App\Exceptions\FolioException;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\StayService;
use App\Services\VoidService;
use App\Support\ApprovalQueue;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $this->owner = owner();
    openShift($this->property);
    $this->resepsionis = receptionist($this->property);
    $this->voids = app(VoidService::class);
    $this->r = inHouse(roomNumber($this->property, '101'), 2);
    $this->charge = app(FolioService::class)->addCharge($this->r, $this->resepsionis, 'Minibar', 40_000);
    $this->payment = app(PaymentService::class)->record($this->r, $this->resepsionis, PaymentMethod::Tunai, 100_000);
});

test('resepsionis hanya bisa mengajukan void; tagihan belum berubah', function () {
    $this->voids->request($this->charge, $this->resepsionis, 'Salah input');

    $fresh = $this->charge->fresh();
    expect($fresh->hasVoidRequest())->toBeTrue()
        ->and($fresh->isVoided())->toBeFalse()
        ->and(app(FolioService::class)->summary($this->r)['total'])->toBe(640_000);

    expect(fn () => $this->voids->void($this->charge, $this->resepsionis, 'Langsung'))->toThrow(FolioException::class)
        ->and(fn () => $this->voids->approve($this->charge, $this->resepsionis))->toThrow(FolioException::class);
});

test('owner menyetujui void: alasan tercatat, baris tetap ada, tagihan turun', function () {
    $this->voids->request($this->charge, $this->resepsionis, 'Salah input');
    $this->voids->approve($this->charge, $this->owner);

    $fresh = FolioItem::withoutGlobalScopes()->find($this->charge->id);
    expect($fresh->isVoided())->toBeTrue()
        ->and($fresh->void_reason)->toBe('Salah input')
        ->and($fresh->voided_by)->toBe($this->owner->id)
        ->and(app(FolioService::class)->summary($this->r)['total'])->toBe(600_000);
});

test('owner menolak pengajuan void: baris tetap berlaku', function () {
    $this->voids->request($this->payment, $this->resepsionis, 'Ragu');
    $this->voids->reject($this->payment, $this->owner);

    expect($this->payment->fresh()->hasVoidRequest())->toBeFalse()->and($this->payment->fresh()->isVoided())->toBeFalse();
});

test('void wajib beralasan dan tidak bisa dilakukan dua kali', function () {
    expect(fn () => $this->voids->void($this->charge, $this->owner, ' '))->toThrow(FolioException::class);

    $this->voids->void($this->charge, $this->owner, 'Salah input');

    expect(fn () => $this->voids->void($this->charge, $this->owner, 'Lagi'))->toThrow(FolioException::class, 'sudah di-void');
});

test('biaya kamar tidak bisa di-void manual', function () {
    $room = FolioItem::withoutGlobalScopes()->where('reservation_id', $this->r->id)->where('type', 'kamar')->first();

    expect(fn () => $this->voids->void($room, $this->owner, 'Coba hapus'))->toThrow(FolioException::class, 'Biaya kamar');
});

test('void pembayaran tetap menyimpan baris dan nomor kuitansinya', function () {
    $this->voids->void($this->payment, $this->owner, 'Salah nominal');

    $p = Payment::withoutGlobalScopes()->find($this->payment->id);
    expect($p)->not->toBeNull()->and($p->receipt_no)->toBe(1)->and($p->isVoided())->toBeTrue();

    $next = app(PaymentService::class)->record($this->r, $this->owner, PaymentMethod::Tunai, 50_000);
    expect($next->receipt_no)->toBe(2); // nomor tidak dipakai ulang
});

test('antrean persetujuan owner memuat diskon besar, void, dan check-out belum lunas', function () {
    app(FolioService::class)->addDiscount($this->r, $this->resepsionis, 'Komplain', 100_000);
    $this->voids->request($this->charge, $this->resepsionis, 'Salah');
    app(StayService::class)->requestCheckoutApproval($this->r, $this->resepsionis);
    $this->actingAs($this->owner);

    $queue = ApprovalQueue::forOwner();

    expect($queue)->toHaveCount(1)->and($queue[0]['reasons'])->toHaveCount(3);
});

test('lewat HTTP: resepsionis mengajukan, owner menyetujui', function () {
    $this->withSession(['current_property_id' => $this->property->id]);

    $this->actingAs($this->resepsionis)->post(route('folio-items.void', $this->charge), ['reason' => 'Salah input'])
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'dikirim ke owner'));
    $this->actingAs($this->resepsionis)->post(route('folio-items.void-approve', $this->charge))->assertForbidden();

    $this->actingAs($this->owner)->post(route('folio-items.void-approve', $this->charge))->assertSessionHas('success');
    expect($this->charge->fresh()->isVoided())->toBeTrue();
});
