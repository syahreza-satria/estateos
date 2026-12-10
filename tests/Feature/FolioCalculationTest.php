<?php

use App\Enums\PaymentMethod;
use App\Models\FolioItem;
use App\Models\Property;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\StayService;
use App\Services\VoidService;

function folioFor(Property $property, int $nights = 2): array
{
    $r = confirmedStay(roomNumber($property, '101'), inDays(0), inDays($nights));

    return [$r, fn () => app(FolioService::class)->summary($r->fresh())];
}

test('sebelum check-in folio diproyeksikan dari reservation_rooms: malam x tarif', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 0, 'service_percent' => 0]);
    [, $summary] = folioFor($property, 3);

    $s = $summary();

    expect($s['room_total'])->toBe(900_000)
        ->and($s['total'])->toBe(900_000)
        ->and($s['room_lines'])->toHaveCount(1)
        ->and($s['room_lines'][0]['nights'])->toBe(3);
});

test('check-in membuat biaya kamar per malam otomatis dan nilainya sama dengan proyeksi', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 0, 'service_percent' => 0]);
    [$r, $summary] = folioFor($property, 3);
    $before = $summary()['total'];

    app(StayService::class)->checkIn($r, owner());

    expect(FolioItem::withoutGlobalScopes()->where('reservation_id', $r->id)->where('type', 'kamar')->count())->toBe(3)
        ->and($summary()['total'])->toBe($before);
});

test('harga sudah termasuk pajak: total tidak berubah, pajak adalah bagian di dalamnya', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 10, 'service_percent' => 0, 'price_includes_tax' => true]);
    [, $summary] = folioFor($property, 1);

    $s = $summary();

    expect($s['total'])->toBe(300_000)->and($s['tax'])->toBe(27_273)->and($s['tax_included'])->toBeTrue();
});

test('harga belum termasuk pajak: service dari dasar, pajak dari dasar + service', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 10, 'service_percent' => 5, 'price_includes_tax' => false]);
    [, $summary] = folioFor($property, 1);

    $s = $summary();

    // 300.000 + service 15.000 = 315.000; pajak 10% = 31.500
    expect($s['service'])->toBe(15_000)->and($s['tax'])->toBe(31_500)->and($s['total'])->toBe(346_500);
});

test('biaya tambahan dan diskon masuk hitungan; void tidak dihitung tetapi tetap tersimpan', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $owner = owner();
    $r = inHouse(roomNumber($property, '101'), 2);
    $folio = app(FolioService::class);

    $laundry = $folio->addCharge($r, $owner, 'Laundry', 50_000);
    $folio->addDiscount($r, $owner, 'Tamu langganan', 20_000);

    expect($folio->summary($r)['total'])->toBe(630_000);

    app(VoidService::class)->void($laundry, $owner, 'Salah input');

    expect($folio->summary($r)['total'])->toBe(580_000)
        ->and(FolioItem::withoutGlobalScopes()->find($laundry->id))->not->toBeNull()
        ->and($folio->summary($r)['items']->firstWhere('id', $laundry->id)->isVoided())->toBeTrue();
});

test('pembayaran yang di-void tidak mengurangi tagihan', function () {
    $property = propertyWithRooms();
    $property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $owner = owner();
    $r = confirmedStay(roomNumber($property, '101'), inDays(1), inDays(2));
    openShift($property);

    $p = app(PaymentService::class)->record($r, $owner, PaymentMethod::Tunai, 100_000);
    expect(app(FolioService::class)->summary($r)['balance'])->toBe(200_000);

    app(VoidService::class)->void($p, $owner, 'Salah nominal');

    expect(app(FolioService::class)->summary($r)['balance'])->toBe(300_000);
});
