<?php

use App\Enums\ReservationStatus;
use App\Services\BookingService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('kalender memuat kamar, blok reservasi aktif, dan mengabaikan yang batal', function () {
    $p = propertyWithRooms(3);
    $kept = book(roomNumber($p, '101'), inDays(2), inDays(4), 'Tamu Aktif');
    $cancelled = book(roomNumber($p, '102'), inDays(2), inDays(4), 'Tamu Batal');
    app(BookingService::class)->transition($cancelled, ReservationStatus::Batal);
    book(roomNumber($p, '103'), inDays(60), inDays(62), 'Di luar rentang');

    $this->actingAs(receptionist($p))->get(route('calendar'))->assertInertia(fn ($page) => $page
        ->component('calendar/index')
        ->where('days', 31)
        ->has('rooms', 3)
        ->has('stays', 1)
        ->where('stays.0.guest', 'Tamu Aktif')
        ->where('stays.0.reservation_id', $kept->id)
        ->where('stays.0.status', 'tentatif'));
});

test('blok yang mulai sebelum rentang tetapi masih berlangsung ikut tampil', function () {
    $p = propertyWithRooms(1);
    book(roomNumber($p, '101'), inDays(-3), inDays(1), 'Menginap Sejak Kemarin');

    $this->actingAs(receptionist($p))->get(route('calendar'))->assertInertia(fn ($page) => $page->has('stays', 1));
});

test('rentang dapat digeser lewat parameter start', function () {
    $p = propertyWithRooms(1);
    book(roomNumber($p, '101'), inDays(40), inDays(42), 'Bulan Depan');
    $staff = receptionist($p);

    $this->actingAs($staff)->get(route('calendar'))->assertInertia(fn ($page) => $page->has('stays', 0));
    $this->get(route('calendar', ['start' => inDays(35)->toDateString()]))->assertInertia(fn ($page) => $page
        ->where('start', inDays(35)->toDateString())->has('stays', 1));
});

test('kalender 50 kamar x 31 hari cepat dan jumlah query tetap kecil', function () {
    $p = propertyWithRooms(50);
    $svc = app(BookingService::class);
    $rooms = $p->rooms()->get();
    foreach ($rooms as $i => $room) {
        // ~3 reservasi per kamar dalam rentang 31 hari
        foreach ([[1, 4], [8, 11], [18, 25]] as [$a, $b]) {
            book($room, inDays($a + ($i % 3)), inDays($b + ($i % 3)), "Tamu {$i}-{$a}");
        }
    }
    $staff = receptionist($p);
    openShift($p); // kasus terberat: ringkasan sidebar ikut menghitung kas laci

    DB::flushQueryLog();
    DB::enableQueryLog();
    $t = microtime(true);
    $response = $this->actingAs($staff)->get(route('calendar'));
    $ms = (microtime(true) - $t) * 1000;
    $queries = count(DB::getQueryLog());

    $response->assertInertia(fn ($page) => $page->has('rooms', 50)->has('stays', 150));
    // Termasuk sekitar 11 query tetap untuk ringkasan sidebar; tidak boleh tumbuh seiring data.
    expect($queries)->toBeLessThanOrEqual(20)
        ->and($ms)->toBeLessThan(1000);
});
