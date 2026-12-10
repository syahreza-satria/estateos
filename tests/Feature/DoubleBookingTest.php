<?php

use App\Enums\ReservationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\RoomUnavailableException;
use App\Models\ReservationRoomNight;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\BookingService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->property = propertyWithRooms(3);
    $this->room = roomNumber($this->property, '101');
    $this->bookings = app(BookingService::class);
});

test('booking membuat reservasi tentatif dengan satu baris per malam dan tarif dari tipe kamar', function () {
    $r = book($this->room, inDays(2), inDays(5));

    $stay = $r->roomStays()->first();
    expect($r->status)->toBe(ReservationStatus::Tentatif)
        ->and($stay->rate)->toBe(300_000)
        ->and($stay->nightsCount())->toBe(3)
        ->and(ReservationRoomNight::where('room_id', $this->room->id)->where('active_flag', 1)->count())->toBe(3);
});

test('kamar yang sama tidak dapat dipesan pada tanggal yang bertumpang tindih', function (int $in, int $out) {
    book($this->room, inDays(10), inDays(13)); // malam 10, 11, 12

    expect(fn () => book($this->room, inDays($in), inDays($out)))->toThrow(RoomUnavailableException::class);
    expect(ReservationRoomNight::where('room_id', $this->room->id)->count())->toBe(3);
})->with([
    'sama persis' => [10, 13],
    'menimpa awal' => [8, 11],
    'menimpa akhir' => [12, 15],
    'di dalam' => [11, 12],
    'melingkupi' => [9, 14],
    'satu malam di awal' => [10, 11],
    'satu malam di akhir' => [12, 13],
]);

test('check-out hari yang sama dengan check-in tamu lain diperbolehkan (back-to-back)', function () {
    book($this->room, inDays(10), inDays(13));

    $before = book($this->room, inDays(8), inDays(10));
    $after = book($this->room, inDays(13), inDays(15));

    expect($before->exists)->toBeTrue()->and($after->exists)->toBeTrue();
});

test('kamar berbeda atau tanggal berbeda tidak bentrok', function () {
    book($this->room, inDays(10), inDays(13));

    expect(book(roomNumber($this->property, '102'), inDays(10), inDays(13))->exists)->toBeTrue()
        ->and(book($this->room, inDays(20), inDays(22))->exists)->toBeTrue();
});

test('kamar dengan nomor yang sama di properti lain tidak ikut bentrok', function () {
    $other = propertyWithRooms(1);
    book($this->room, inDays(10), inDays(13));

    expect(book(roomNumber($other, '101'), inDays(10), inDays(13))->exists)->toBeTrue();
});

test('pesan error menyebut kamar dan tanggal yang bentrok', function () {
    book($this->room, inDays(10), inDays(13));

    try {
        book($this->room, inDays(11), inDays(15));
    } catch (RoomUnavailableException $e) {
        expect($e->getMessage())->toContain('Kamar 101')->toContain(inDays(11)->translatedFormat('j M'));

        return;
    }
    $this->fail('RoomUnavailableException tidak dilempar.');
});

test('kamar dalam perbaikan tidak dapat dipesan', function () {
    $this->room->update(['status' => 'perbaikan']);

    expect(fn () => book($this->room, inDays(1), inDays(2)))->toThrow(RoomUnavailableException::class, 'perbaikan');
});

test('constraint database menolak malam ganda meski service dilewati', function () {
    $r = book($this->room, inDays(10), inDays(12));
    $stay = $r->roomStays()->first();

    expect(fn () => DB::table('reservation_room_nights')->insert([
        'reservation_room_id' => $stay->id, 'room_id' => $this->room->id,
        'night' => inDays(10)->toDateString(), 'active_flag' => 1,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('constraint database menolak tanggal check-out yang tidak setelah check-in', function () {
    $r = book($this->room, inDays(10), inDays(12));

    expect(fn () => DB::table('reservation_rooms')->where('id', $r->roomStays()->first()->id)
        ->update(['check_out' => inDays(10)->toDateString()]))->toThrow(QueryException::class);
});

test('pembatalan membebaskan kamar sehingga dapat dipesan ulang', function () {
    $r = book($this->room, inDays(10), inDays(13));

    $this->bookings->transition($r, ReservationStatus::Batal);

    $stay = $r->roomStays()->first();
    expect($stay->is_active)->toBeFalse()
        ->and(ReservationRoomNight::where('reservation_room_id', $stay->id)->whereNotNull('active_flag')->count())->toBe(0);
    expect(book($this->room, inDays(10), inDays(13))->exists)->toBeTrue();
});

test('no-show dari terkonfirmasi membebaskan kamar', function () {
    $r = book($this->room, inDays(10), inDays(13));
    $this->bookings->transition($r, ReservationStatus::Terkonfirmasi);
    $this->bookings->transition($r, ReservationStatus::NoShow);

    expect(book($this->room, inDays(11), inDays(12))->exists)->toBeTrue();
});

test('beberapa reservasi batal pada kamar dan malam yang sama tidak saling bentrok di database', function () {
    foreach (range(1, 3) as $i) {
        $r = book($this->room, inDays(10), inDays(12));
        $this->bookings->transition($r, ReservationStatus::Batal);
    }

    expect(ReservationRoomNight::where('room_id', $this->room->id)->count())->toBe(6);
});

test('transisi tidak sah ditolak dan status tidak berubah', function (ReservationStatus $from, ReservationStatus $to) {
    $r = book($this->room, inDays(10), inDays(12));
    $r->forceFill(['status' => $from])->save();

    expect(fn () => $this->bookings->transition($r, $to))->toThrow(InvalidStatusTransition::class);
    expect($r->fresh()->status)->toBe($from);
})->with([
    'tentatif -> no_show' => [ReservationStatus::Tentatif, ReservationStatus::NoShow],
    'tentatif -> menginap' => [ReservationStatus::Tentatif, ReservationStatus::Menginap],
    'terkonfirmasi -> tentatif' => [ReservationStatus::Terkonfirmasi, ReservationStatus::Tentatif],
    'menginap -> batal' => [ReservationStatus::Menginap, ReservationStatus::Batal],
    'check_out -> menginap' => [ReservationStatus::CheckOut, ReservationStatus::Menginap],
    'batal -> terkonfirmasi' => [ReservationStatus::Batal, ReservationStatus::Terkonfirmasi],
    'no_show -> terkonfirmasi' => [ReservationStatus::NoShow, ReservationStatus::Terkonfirmasi],
]);

test('alur normal tentatif sampai check-out berjalan dan kamar tetap terpakai', function () {
    $r = book($this->room, inDays(10), inDays(12));

    foreach ([ReservationStatus::Terkonfirmasi, ReservationStatus::Menginap, ReservationStatus::CheckOut] as $s) {
        $this->bookings->transition($r, $s);
    }

    expect($r->fresh()->status)->toBe(ReservationStatus::CheckOut)
        ->and(fn () => book($this->room, inDays(10), inDays(12)))->toThrow(RoomUnavailableException::class);
});

test('jadwal ulang memindahkan malam ke tanggal baru', function () {
    $r = book($this->room, inDays(10), inDays(12));
    $stay = $r->roomStays()->first();

    $this->bookings->reschedule($stay, $this->room, inDays(20), inDays(23));

    expect(book($this->room, inDays(10), inDays(12))->exists)->toBeTrue(); // malam lama bebas
    expect(fn () => book($this->room, inDays(21), inDays(22)))->toThrow(RoomUnavailableException::class); // malam baru terisi
    expect($stay->fresh()->nightsCount())->toBe(3);
});

test('jadwal ulang yang bentrok dibatalkan seluruhnya dan jadwal lama tetap utuh', function () {
    $r = book($this->room, inDays(10), inDays(12));
    book($this->room, inDays(20), inDays(22), 'Tamu Lain');
    $stay = $r->roomStays()->first();

    expect(fn () => $this->bookings->reschedule($stay, $this->room, inDays(19), inDays(21)))
        ->toThrow(RoomUnavailableException::class);

    expect($stay->fresh()->check_in->toDateString())->toBe(inDays(10)->toDateString())
        ->and(ReservationRoomNight::where('reservation_room_id', $stay->id)->where('active_flag', 1)->count())->toBe(2)
        ->and(fn () => book($this->room, inDays(10), inDays(11)))->toThrow(RoomUnavailableException::class);
});

test('jadwal ulang dapat memperpanjang dan memindah kamar, tarif mengikuti tipe kamar baru', function () {
    $r = book($this->room, inDays(10), inDays(12));
    $stay = $r->roomStays()->first();
    $suite = RoomType::factory()->create(['property_id' => $this->property->id, 'base_rate' => 900_000]);
    $new = Room::factory()->create(['property_id' => $this->property->id, 'room_type_id' => $suite->id, 'number' => '201']);

    $this->bookings->reschedule($stay, $new, inDays(10), inDays(14));

    expect($stay->fresh())->room_id->toBe($new->id)->rate->toBe(900_000)
        ->and(book($this->room, inDays(10), inDays(14))->exists)->toBeTrue();
});

test('reservasi yang sudah menginap tidak dapat dijadwal ulang', function () {
    $r = book($this->room, inDays(10), inDays(12));
    $r->forceFill(['status' => ReservationStatus::Menginap])->save();

    expect(fn () => $this->bookings->reschedule($r->roomStays()->first(), $this->room, inDays(10), inDays(13)))
        ->toThrow(InvalidStatusTransition::class);
});

test('tamu dengan nama dan HP sama dipakai ulang, nomor HP dinormalisasi', function () {
    $a = book($this->room, inDays(1), inDays(2), 'Budi Santoso', '0812-3456-789');
    $b = book(roomNumber($this->property, '102'), inDays(1), inDays(2), 'budi santoso', '0812 3456 789');
    $c = book(roomNumber($this->property, '103'), inDays(1), inDays(2), 'Budi Lain', '081234567 89');

    expect($a->guest_id)->toBe($b->guest_id)->and($a->guest_id)->not->toBe($c->guest_id)
        ->and($a->guest->phone)->toBe('08123456789');
});
