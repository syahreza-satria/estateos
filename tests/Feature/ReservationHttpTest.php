<?php

use App\Enums\ReservationStatus;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\ReservationRoomNight;
use App\Models\Room;
use App\Services\BookingService;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->property = propertyWithRooms(3);
    $this->room = roomNumber($this->property, '101');
    $this->staff = receptionist($this->property);
    $this->actingAs($this->staff);
});

function bookingPayload(Room $room, array $overrides = []): array
{
    return array_merge([
        'room_id' => $room->id,
        'check_in' => inDays(3)->toDateString(),
        'check_out' => inDays(5)->toDateString(),
        'guest_name' => 'Siti Aminah',
        'guest_phone' => '0812-1111-2222',
        'source' => 'walk_in',
        'adults' => 2,
    ], $overrides);
}

test('resepsionis membuat booking dari kalender dengan field minimal', function () {
    $this->post(route('reservations.store'), bookingPayload($this->room))
        ->assertSessionHasNoErrors()
        ->assertRedirect()
        ->assertSessionHas('success');

    $r = Reservation::with('guest')->firstOrFail();
    expect($r->status)->toBe(ReservationStatus::Tentatif)
        ->and($r->property_id)->toBe($this->property->id)
        ->and($r->created_by)->toBe($this->staff->id)
        ->and($r->guest->name)->toBe('Siti Aminah')
        ->and($r->roomStays()->first()->rate)->toBe(300_000);
});

test('booking bentrok menampilkan pesan error yang ramah, tanpa membuat data setengah jadi', function () {
    $this->post(route('reservations.store'), bookingPayload($this->room));
    $count = [Reservation::count(), Guest::count(), ReservationRoomNight::count()];

    $this->post(route('reservations.store'), bookingPayload($this->room, ['guest_name' => 'Orang Lain', 'check_in' => inDays(4)->toDateString(), 'check_out' => inDays(6)->toDateString()]))
        ->assertSessionHasErrors('room_id');
    expect(session('errors')->first('room_id'))->toContain('Kamar 101 sudah terisi')->toContain('Pilih kamar atau tanggal lain');

    expect([Reservation::count(), Guest::count(), ReservationRoomNight::count()])->toBe($count);
});

test('validasi booking', function (array $override, string $field) {
    $this->post(route('reservations.store'), bookingPayload($this->room, $override))->assertSessionHasErrors($field);
    expect(Reservation::count())->toBe(0);
})->with([
    'tanpa nama' => [['guest_name' => ''], 'guest_name'],
    'check-in di masa lalu' => [fn () => ['check_in' => inDays(-1)->toDateString(), 'check_out' => inDays(1)->toDateString()], 'check_in'],
    'check-out sama dengan check-in' => [fn () => ['check_in' => inDays(3)->toDateString(), 'check_out' => inDays(3)->toDateString()], 'check_out'],
    'check-out sebelum check-in' => [fn () => ['check_in' => inDays(5)->toDateString(), 'check_out' => inDays(3)->toDateString()], 'check_out'],
    'terlalu lama' => [fn () => ['check_in' => inDays(1)->toDateString(), 'check_out' => inDays(95)->toDateString()], 'check_out'],
    'sumber tidak dikenal' => [['source' => 'facebook'], 'source'],
    'OTA tanpa nomor booking' => [['source' => 'traveloka'], 'ota_ref'],
    'HP tidak valid' => [['guest_phone' => 'abc'], 'guest_phone'],
    'tamu 0' => [['adults' => 0], 'adults'],
]);

test('sumber OTA dengan nomor booking diterima dan nomor OTA dihapus bila sumber bukan OTA', function () {
    $this->post(route('reservations.store'), bookingPayload($this->room, ['source' => 'agoda', 'ota_ref' => 'AG-998877']))->assertSessionHasNoErrors();
    $this->post(route('reservations.store'), bookingPayload(roomNumber($this->property, '102'), ['source' => 'walk_in', 'ota_ref' => 'ignored']))->assertSessionHasNoErrors();

    expect(Reservation::orderBy('id')->pluck('ota_ref')->all())->toBe(['AG-998877', null]);
});

test('kamar milik properti lain ditolak walau id-nya valid', function () {
    $otherRoom = roomNumber(propertyWithRooms(1), '101');

    $this->post(route('reservations.store'), bookingPayload($otherRoom))->assertSessionHasErrors('room_id');

    expect(Reservation::withoutGlobalScopes()->count())->toBe(0);
});

test('no-show lewat endpoint status mengikuti state machine; konfirmasi hanya lewat pembayaran', function () {
    $r = book($this->room, inDays(3), inDays(5));

    $this->put(route('reservations.status', $r), ['status' => 'terkonfirmasi'])->assertSessionHasErrors('status');
    app(BookingService::class)->transition($r, ReservationStatus::Terkonfirmasi);

    $this->put(route('reservations.status', $r), ['status' => 'no_show'])->assertSessionHas('success');
    expect($r->fresh()->status)->toBe(ReservationStatus::NoShow);

    $this->put(route('reservations.status', $r), ['status' => 'terkonfirmasi'])->assertSessionHasErrors('status');
    expect($r->fresh()->status)->toBe(ReservationStatus::NoShow);
});

test('tentatif tidak dapat langsung no-show', function () {
    $r = book($this->room, inDays(3), inDays(5));

    $this->put(route('reservations.status', $r), ['status' => 'no_show'])->assertSessionHas('error');

    expect($r->fresh()->status)->toBe(ReservationStatus::Tentatif);
});

test('endpoint status menolak check-in dan check-out pada M2', function (string $status) {
    $r = book($this->room, inDays(3), inDays(5));

    $this->put(route('reservations.status', $r), ['status' => $status])->assertSessionHasErrors('status');
})->with(['menginap', 'check_out', 'ngawur']);

test('pembatalan lewat endpoint membebaskan kamar', function () {
    $r = book($this->room, inDays(3), inDays(5));

    $this->put(route('reservations.status', $r), ['status' => 'batal']);

    $this->post(route('reservations.store'), bookingPayload($this->room, ['guest_name' => 'Pengganti']))->assertSessionHasNoErrors();
});

test('detail reservasi menampilkan aksi yang tersedia', function () {
    $r = book($this->room, inDays(3), inDays(5));

    $this->get(route('reservations.show', $r))->assertInertia(fn ($page) => $page
        ->component('reservations/show')
        ->where('actions.0.value', 'batal')
        ->where('stays.0.total', 600_000)
        ->where('canReschedule', true));
});

test('jadwal ulang lewat endpoint, termasuk pesan ramah saat bentrok', function () {
    $r = book($this->room, inDays(3), inDays(5));
    book(roomNumber($this->property, '102'), inDays(3), inDays(5), 'Lain');
    $stay = $r->roomStays()->first();

    $this->put(route('reservation-rooms.update', $stay), ['room_id' => roomNumber($this->property, '102')->id, 'check_in' => inDays(3)->toDateString(), 'check_out' => inDays(5)->toDateString()])
        ->assertSessionHasErrors('room_id');

    $this->put(route('reservation-rooms.update', $stay), ['room_id' => roomNumber($this->property, '103')->id, 'check_in' => inDays(4)->toDateString(), 'check_out' => inDays(7)->toDateString()])
        ->assertSessionHasNoErrors();

    expect($stay->fresh())->room_id->toBe(roomNumber($this->property, '103')->id);
});

test('ubah detail reservasi', function () {
    $r = book($this->room, inDays(3), inDays(5));

    $this->put(route('reservations.update', $r), ['source' => 'telepon_wa', 'adults' => 3, 'notes' => 'Minta lantai atas'])->assertSessionHasNoErrors();

    expect($r->fresh())->adults->toBe(3)->notes->toBe('Minta lantai atas');
});

test('pencarian berdasarkan nama, nomor HP, nomor booking OTA, dan nomor reservasi', function () {
    $a = book($this->room, inDays(3), inDays(5), 'Siti Aminah', '081211112222');
    $b = book(roomNumber($this->property, '102'), inDays(3), inDays(5), 'Budi', '085999888777');
    $b->update(['source' => 'traveloka', 'ota_ref' => 'TVL-20260001']);

    $search = fn (string $q) => collect($this->get(route('reservations.index', ['q' => $q]))->inertiaProps('reservations.data'))->pluck('id')->all();

    expect($search('aminah'))->toBe([$a->id])
        ->and($search('0859'))->toBe([$b->id])
        ->and($search('TVL-2026'))->toBe([$b->id])
        ->and($search((string) $a->id))->toBe([$a->id])
        ->and($search('tidak ada'))->toBe([]);
});

test('pencarian tidak menganggap % dan _ sebagai wildcard', function () {
    book($this->room, inDays(3), inDays(5), 'Siti Aminah');

    expect($this->get(route('reservations.index', ['q' => '%']))->inertiaProps('reservations.data'))->toBe([]);
});

test('daftar check-in dan check-out hari ini', function () {
    $in = book($this->room, inDays(0), inDays(2), 'Datang Hari Ini');
    $out = book(roomNumber($this->property, '102'), inDays(-2), inDays(0), 'Pergi Hari Ini');
    $out->forceFill(['status' => ReservationStatus::Menginap])->save();
    book(roomNumber($this->property, '103'), inDays(1), inDays(3), 'Besok');

    $this->get(route('today'))->assertInertia(fn ($page) => $page
        ->has('checkIns', 1)->where('checkIns.0.guest', 'Datang Hari Ini')
        ->has('checkOuts', 1)->where('checkOuts.0.guest', 'Pergi Hari Ini'));
});

test('resepsionis diarahkan ke kalender, owner ke dashboard', function () {
    $this->get('/')->assertRedirect(route('calendar'));

    $this->actingAs(owner())->get('/')->assertOk();
});
