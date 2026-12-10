<?php

use App\Models\FolioItem;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\ReservationRoomNight;
use App\Models\RoomType;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->property->update(['tax_percent' => 0, 'service_percent' => 0]);
    $this->room = roomNumber($this->property, '101');
    $this->resepsionis = receptionist($this->property);
});

function stayOf(Reservation $reservation): ReservationRoom
{
    return ReservationRoom::withoutGlobalScopes()->where('reservation_id', $reservation->id)->firstOrFail();
}

function extendStay(ReservationRoom $stay, int $days)
{
    return test()->actingAs(test()->resepsionis)
        ->from('/reservations/'.$stay->reservation_id)
        ->post("/reservation-rooms/{$stay->id}/extend", ['check_out' => inDays($days)->toDateString()]);
}

function roomCharges(Reservation $reservation)
{
    return FolioItem::withoutGlobalScopes()->where('reservation_id', $reservation->id)->orderBy('service_date')->get();
}

test('perpanjangan mengunci malam tambahan dan menagihnya dengan tarif lama', function () {
    $r = inHouse($this->room, 2);
    RoomType::withoutGlobalScopes()->findOrFail($this->room->room_type_id)->update(['base_rate' => 500_000]);

    extendStay(stayOf($r), 4)->assertSessionHasNoErrors();

    expect(stayOf($r)->check_out->toDateString())->toBe(inDays(4)->toDateString())
        ->and(ReservationRoomNight::query()->where('room_id', $this->room->id)->count())->toBe(4)
        ->and(roomCharges($r))->toHaveCount(4)
        ->and((int) roomCharges($r)->sum('amount'))->toBe(1_200_000);
});

test('perpanjangan ditolak bila kamar sudah dipesan tamu lain', function () {
    $r = inHouse($this->room, 2);
    book($this->room, inDays(3), inDays(5), 'Tamu Berikutnya');

    extendStay(stayOf($r), 4)->assertSessionHasErrors('check_out');

    expect(stayOf($r)->check_out->toDateString())->toBe(inDays(2)->toDateString())
        ->and(roomCharges($r))->toHaveCount(2);
});

test('perpanjangan sampai tepat sebelum tamu berikutnya diterima', function () {
    $r = inHouse($this->room, 2);
    book($this->room, inDays(3), inDays(5), 'Tamu Berikutnya');

    extendStay(stayOf($r), 3)->assertSessionHasNoErrors();

    expect(roomCharges($r))->toHaveCount(3);
});

test('hanya tamu yang sedang menginap yang bisa diperpanjang', function () {
    $r = confirmedStay($this->room, inDays(0), inDays(2));

    extendStay(stayOf($r), 4)->assertSessionHasErrors('check_out');

    expect(roomCharges($r))->toHaveCount(0);
});

test('tanggal baru harus setelah check-out lama', function () {
    $r = inHouse($this->room, 3);

    extendStay(stayOf($r), 2)->assertSessionHasErrors('check_out');
    extendStay(stayOf($r), 3)->assertSessionHasErrors('check_out');

    expect(roomCharges($r))->toHaveCount(3);
});

test('tamu yang lewat tanggal check-out ditagih semua malamnya saat diperpanjang', function () {
    $r = inHouse($this->room, 1);
    $this->travelTo(now()->addDays(2));

    extendStay(stayOf($r), 1)->assertSessionHasNoErrors();

    // Hari 0 sampai hari 3.
    expect(roomCharges($r))->toHaveCount(3);
});
