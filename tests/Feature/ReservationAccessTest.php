<?php

use App\Enums\ReservationStatus;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->a = propertyWithRooms(2);
    $this->b = propertyWithRooms(2);
    $this->resA = book(roomNumber($this->a, '101'), inDays(3), inDays(5), 'Tamu A', '081100000001');
    $this->resB = book(roomNumber($this->b, '101'), inDays(3), inDays(5), 'Tamu B', '081100000002');
});

test('resepsionis hanya melihat reservasi dan blok kamar di propertinya', function () {
    $this->actingAs(receptionist($this->a));

    expect(Reservation::pluck('id')->all())->toBe([$this->resA->id])
        ->and(ReservationRoom::pluck('reservation_id')->all())->toBe([$this->resA->id]);
});

test('owner melihat semua reservasi', function () {
    $this->actingAs(owner());

    expect(Reservation::count())->toBe(2);
});

test('resepsionis tidak dapat membuka, mengubah, mengubah status, atau menjadwal ulang reservasi properti lain', function () {
    $this->actingAs(receptionist($this->a));
    $stayB = $this->resB->roomStays()->withoutGlobalScopes()->first();

    $this->get(route('reservations.show', $this->resB))->assertNotFound();
    $this->put(route('reservations.update', $this->resB), ['source' => 'walk_in', 'adults' => 1])->assertNotFound();
    $this->put(route('reservations.status', $this->resB), ['status' => 'batal'])->assertNotFound();
    $this->put(route('reservation-rooms.update', $stayB), ['room_id' => roomNumber($this->a, '102')->id, 'check_in' => inDays(3)->toDateString(), 'check_out' => inDays(5)->toDateString()])->assertNotFound();

    expect($this->resB->fresh()->status)->toBe(ReservationStatus::Tentatif);
});

test('pencarian tidak membocorkan reservasi properti lain', function () {
    $this->actingAs(receptionist($this->a));

    expect($this->get(route('reservations.index', ['q' => 'Tamu B']))->inertiaProps('reservations.data'))->toBe([])
        ->and($this->get(route('reservations.index', ['q' => '081100000002']))->inertiaProps('reservations.data'))->toBe([])
        ->and($this->get(route('reservations.index', ['q' => (string) $this->resB->id]))->inertiaProps('reservations.data'))->toBe([]);
});

test('kalender dan daftar hari ini hanya memuat properti aktif milik user', function () {
    $staff = receptionist($this->a, $this->b);
    $this->actingAs($staff)->withSession(['current_property_id' => $this->a->id]);

    $this->get(route('calendar'))->assertInertia(fn ($page) => $page
        ->has('stays', 1)->where('stays.0.guest', 'Tamu A')->has('rooms', 2));
});

test('tamu hanya terlihat oleh resepsionis yang punya reservasi tamu itu di propertinya', function () {
    $this->actingAs(receptionist($this->a));

    expect(Guest::accessible()->pluck('name')->all())->toBe(['Tamu A']);

    $this->actingAs(owner());
    expect(Guest::accessible()->count())->toBe(2);
});

test('booking di properti A tidak memakai ulang tamu properti B walau nama dan HP sama', function () {
    $staff = receptionist($this->a);
    $this->actingAs($staff);

    $this->post(route('reservations.store'), [
        'room_id' => roomNumber($this->a, '102')->id,
        'check_in' => inDays(10)->toDateString(), 'check_out' => inDays(11)->toDateString(),
        'guest_name' => 'Tamu B', 'guest_phone' => '081100000002', 'source' => 'walk_in', 'adults' => 1,
    ])->assertSessionHasNoErrors();

    $new = Reservation::latest('id')->first();
    expect($new->guest_id)->not->toBe($this->resB->guest_id);
});

test('resepsionis tanpa properti tidak dapat membuat reservasi', function () {
    $this->actingAs(receptionist());

    $this->post(route('reservations.store'), [
        'room_id' => roomNumber($this->a, '102')->id,
        'check_in' => inDays(10)->toDateString(), 'check_out' => inDays(11)->toDateString(),
        'guest_name' => 'X', 'source' => 'walk_in', 'adults' => 1,
    ])->assertForbidden();
});
