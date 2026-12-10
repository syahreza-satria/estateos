<?php

use App\Exceptions\FolioException;
use App\Services\FolioService;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0, 'discount_limit_percent' => 5]);
    $this->folio = app(FolioService::class);
    $this->resepsionis = receptionist($this->property);
    $this->owner = owner();
    // 2 malam x 300.000 = 600.000; batas 5% = 30.000
    $this->r = inHouse(roomNumber($this->property, '101'), 2);
});

test('diskon sampai batas properti langsung berlaku', function () {
    $item = $this->folio->addDiscount($this->r, $this->resepsionis, 'Promo', 30_000);

    expect($item->approved_at)->not->toBeNull()
        ->and($this->folio->summary($this->r)['total'])->toBe(570_000);
});

test('diskon di atas batas menunggu owner dan belum mengurangi tagihan', function () {
    $item = $this->folio->addDiscount($this->r, $this->resepsionis, 'Komplain AC', 30_001);

    $s = $this->folio->summary($this->r);

    expect($item->isPendingApproval())->toBeTrue()
        ->and($s['total'])->toBe(600_000)
        ->and($s['pending_discount_total'])->toBe(30_001);
});

test('batas dihitung kumulatif atas semua diskon', function () {
    $this->folio->addDiscount($this->r, $this->resepsionis, 'Promo', 20_000);
    $second = $this->folio->addDiscount($this->r, $this->resepsionis, 'Tambahan', 20_000);

    expect($second->isPendingApproval())->toBeTrue();
});

test('owner menyetujui diskon dan tagihan berkurang', function () {
    $item = $this->folio->addDiscount($this->r, $this->resepsionis, 'Komplain AC', 100_000);

    $this->folio->approveDiscount($item, $this->owner);

    expect($this->folio->summary($this->r)['total'])->toBe(500_000)
        ->and($item->fresh()->approved_by)->toBe($this->owner->id);
});

test('resepsionis tidak dapat menyetujui diskon', function () {
    $item = $this->folio->addDiscount($this->r, $this->resepsionis, 'Komplain AC', 100_000);

    expect(fn () => $this->folio->approveDiscount($item, $this->resepsionis))->toThrow(FolioException::class);
});

test('diskon owner langsung berlaku walau di atas batas', function () {
    $item = $this->folio->addDiscount($this->r, $this->owner, 'Kompensasi', 200_000);

    expect($item->approved_at)->not->toBeNull()->and($this->folio->summary($this->r)['total'])->toBe(400_000);
});

test('diskon wajib alasan dan tidak boleh melebihi tagihan', function () {
    expect(fn () => $this->folio->addDiscount($this->r, $this->owner, '   ', 10_000))->toThrow(FolioException::class)
        ->and(fn () => $this->folio->addDiscount($this->r, $this->owner, 'Terlalu besar', 600_001))->toThrow(FolioException::class)
        ->and(fn () => $this->folio->addDiscount($this->r, $this->owner, 'Nol', 0))->toThrow(FolioException::class);
});

test('batas diskon mengikuti pengaturan masing-masing properti', function () {
    $this->property->update(['discount_limit_percent' => 20]);

    $item = $this->folio->addDiscount($this->r, $this->resepsionis, 'Promo besar', 100_000);

    expect($item->approved_at)->not->toBeNull();
});

test('lewat HTTP: alasan wajib dan pesan menunggu persetujuan tampil', function () {
    $this->actingAs($this->resepsionis)->withSession(['current_property_id' => $this->property->id]);

    $this->post(route('folio-items.store', $this->r), ['type' => 'diskon', 'description' => '', 'amount' => 1000])
        ->assertSessionHasErrors('description');

    $this->post(route('folio-items.store', $this->r), ['type' => 'diskon', 'description' => 'AC rusak', 'amount' => 100_000])
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'menunggu persetujuan owner'));
});
