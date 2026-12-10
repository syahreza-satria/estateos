<?php

use App\Enums\ReservationStatus;
use App\Services\BookingService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Kamis; dibekukan agar batas minggu dan bulan tidak bergantung hari test dijalankan.
    $this->travelTo('2026-12-10 09:00:00');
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

test('tampilan awal adalah bulan ini, dari tanggal 1 sampai akhir bulan', function () {
    $p = propertyWithRooms(1);

    $this->actingAs(receptionist($p))->get(route('calendar'))->assertInertia(fn ($page) => $page
        ->where('view', 'bulan')->where('start', '2026-12-01')->where('days', 31));
});

test('tampilan minggu dimulai hari Senin dan berisi tujuh hari', function () {
    $p = propertyWithRooms(2);
    book(roomNumber($p, '101'), inDays(3), inDays(4), 'Minggu Ini'); // Minggu 13 Des
    book(roomNumber($p, '102'), inDays(4), inDays(5), 'Minggu Depan'); // Senin 14 Des

    $this->actingAs(receptionist($p))->get(route('calendar', ['view' => 'minggu']))->assertInertia(fn ($page) => $page
        ->where('start', '2026-12-07')->where('days', 7)
        ->has('stays', 1)->where('stays.0.guest', 'Minggu Ini'));
});

test('tampilan hari memuat yang datang, pulang, dan yang lewat jadwal check-out', function () {
    $p = propertyWithRooms(4);
    book(roomNumber($p, '101'), inDays(0), inDays(2), 'Datang');
    book(roomNumber($p, '102'), inDays(-2), inDays(0), 'Pulang');
    $late = book(roomNumber($p, '103'), inDays(-4), inDays(-2), 'Lewat Jadwal');
    $late->forceFill(['status' => ReservationStatus::Menginap])->save();
    book(roomNumber($p, '104'), inDays(1), inDays(2), 'Besok');
    $staff = receptionist($p);

    $this->actingAs($staff)->get(route('calendar', ['view' => 'hari']))->assertInertia(fn ($page) => $page
        ->where('start', '2026-12-10')->where('days', 1)
        ->where('stays', fn ($stays) => collect($stays)->pluck('guest')->sort()->values()->all() === ['Datang', 'Lewat Jadwal', 'Pulang']));

    // Tamu lewat jadwal hanya ikut di daftar hari ini, bukan di tanggal lain.
    $this->get(route('calendar', ['view' => 'hari', 'date' => '2026-12-11']))->assertInertia(fn ($page) => $page
        ->where('stays', fn ($stays) => collect($stays)->pluck('guest')->sort()->values()->all() === ['Besok', 'Datang']));
});

test('bulan lain dibuka lewat parameter date; tanggal tidak sah kembali ke hari ini', function () {
    $p = propertyWithRooms(1);
    book(roomNumber($p, '101'), inDays(40), inDays(42), 'Bulan Depan');
    $staff = receptionist($p);

    $this->actingAs($staff)->get(route('calendar'))->assertInertia(fn ($page) => $page->has('stays', 0));
    $this->get(route('calendar', ['date' => '2027-01-20']))->assertInertia(fn ($page) => $page
        ->where('start', '2027-01-01')->where('days', 31)->has('stays', 1));
    $this->get(route('calendar', ['view' => 'entah', 'date' => '2027-13-45']))->assertInertia(fn ($page) => $page
        ->where('view', 'bulan')->where('start', '2026-12-01'));
});

test('kalender 50 kamar x 31 hari cepat dan jumlah query tetap kecil', function () {
    $this->travelTo('2026-12-01 09:00:00');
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
