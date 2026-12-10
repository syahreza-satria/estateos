<?php

use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Models\Guest;
use App\Models\Room;
use App\Services\PaymentService;
use App\Services\StayService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->property = propertyWithRooms(3);
    $this->other = propertyWithRooms(2);
    $this->resepsionis = receptionist($this->property);
});

function status(Room $room): RoomStatus
{
    return Room::withoutGlobalScopes()->findOrFail($room->id)->status;
}

test('kamar kosong untuk booking baru tidak memuat yang terisi atau perbaikan', function () {
    book(roomNumber($this->property, '101'), inDays(1), inDays(3));
    roomNumber($this->property, '102')->update(['status' => RoomStatus::Perbaikan]);

    $numbers = fn (int $in, int $out) => collect($this->actingAs($this->resepsionis)
        ->getJson('/available-rooms?check_in='.inDays($in)->toDateString().'&check_out='.inDays($out)->toDateString())
        ->assertOk()->json('rooms'))->pluck('number')->all();

    expect($numbers(2, 4))->toBe(['103'])
        // Hari check-out tamu lama boleh dipakai tamu baru.
        ->and($numbers(3, 4))->toBe(['101', '103']);
});

test('ringkasan sidebar menghitung properti aktif', function () {
    openShift($this->property, 200_000);
    confirmedStay(roomNumber($this->property, '101'), inDays(0), inDays(2));
    inHouse(roomNumber($this->property, '102'), 2);
    inHouse(roomNumber($this->other, '101'), 2);

    $this->actingAs($this->resepsionis)->get('/guests')
        ->assertInertia(fn (Assert $page) => $page
            ->where('desk.shift_open', true)
            ->where('desk.drawer', 200_000)
            ->where('desk.check_ins', 1)
            ->where('desk.check_outs', 0)
            ->where('desk.empty_rooms', 1));
});

test('resepsionis menandai perbaikan lalu siap, tercatat di audit', function () {
    $room = roomNumber($this->property, '101');

    $this->actingAs($this->resepsionis)->put("/room-board/{$room->id}", ['repair' => true])->assertSessionHas('success');
    expect(status($room))->toBe(RoomStatus::Perbaikan);

    $this->actingAs($this->resepsionis)->put("/room-board/{$room->id}", ['repair' => false]);
    expect(status($room))->toBe(RoomStatus::Siap)
        ->and(Activity::query()->where('description', 'Status kamar diubah')->count())->toBe(2)
        ->and(DB::table('room_repair_periods')->where('room_id', $room->id)->count())->toBe(1);

    $this->actingAs(owner())->get('/audit?type=kamar')
        ->assertInertia(fn (Assert $page) => $page->has('activities.data', 2)->where('activities.data.0.subject', "Kamar #{$room->id}"));
});

test('kamar terisi tidak bisa ditandai perbaikan atau dikosongkan dari papan', function () {
    inHouse(roomNumber($this->property, '101'), 2);
    $room = roomNumber($this->property, '101');

    $this->actingAs($this->resepsionis)->put("/room-board/{$room->id}", ['repair' => true])->assertSessionHas('error');
    $this->actingAs($this->resepsionis)->put("/room-board/{$room->id}", ['repair' => false]);

    expect(status($room))->toBe(RoomStatus::Terisi);
});

test('papan kamar menunjukkan keadaan tiap kamar', function () {
    inHouse(roomNumber($this->property, '101'), 2, 'Tamu Menginap');
    confirmedStay(roomNumber($this->property, '102'), inDays(0), inDays(1), 'Tamu Datang');

    $this->actingAs($this->resepsionis)->get('/room-board')
        ->assertInertia(fn (Assert $page) => $page
            ->has('rooms', 3)
            ->where('rooms.0.state', 'terisi')
            ->where('rooms.1.state', 'datang')
            ->where('rooms.1.guest', 'Tamu Datang')
            ->where('rooms.2.state', 'kosong'));
});

test('resepsionis tidak bisa mengubah kamar properti lain', function () {
    $room = roomNumber($this->other, '101');

    $this->actingAs($this->resepsionis)->put("/room-board/{$room->id}", ['repair' => true])->assertNotFound();

    expect(status($room))->toBe(RoomStatus::Siap);
});

test('daftar dan detail tamu dibatasi ke properti sendiri', function () {
    $mine = book(roomNumber($this->property, '101'), inDays(1), inDays(2), 'Tamu Saya', '0811111111');
    $theirs = book(roomNumber($this->other, '101'), inDays(1), inDays(2), 'Tamu Lain', '0822222222');

    $this->actingAs($this->resepsionis)->get('/guests')
        ->assertInertia(fn (Assert $page) => $page
            ->has('guests.data', 1)
            ->where('guests.data.0.name', 'Tamu Saya')
            ->where('guests.data.0.reservations', 1)
            ->where('guests.data.0.last_check_in', inDays(1)->toDateString()));

    $this->actingAs($this->resepsionis)->get("/guests/{$mine->guest_id}")->assertOk();
    $this->actingAs($this->resepsionis)->get("/guests/{$theirs->guest_id}")->assertNotFound();
    $this->actingAs($this->resepsionis)->put("/guests/{$theirs->guest_id}", ['name' => 'Diganti'])->assertNotFound();

    $this->actingAs($this->resepsionis)->put("/guests/{$mine->guest_id}", ['name' => 'Tamu Saya Baru', 'phone' => '0811111111']);
    expect(Guest::find($mine->guest_id)->name)->toBe('Tamu Saya Baru')
        ->and(Guest::find($theirs->guest_id)->name)->toBe('Tamu Lain');
});

test('kuitansi dicari berdasarkan nomor atau nama, hanya properti aktif', function () {
    openShift($this->property);
    openShift($this->other);
    $mine = confirmedStay(roomNumber($this->property, '101'), inDays(0), inDays(1), 'Budi');
    $theirs = confirmedStay(roomNumber($this->other, '101'), inDays(0), inDays(1), 'Budi');
    $payment = app(PaymentService::class)->record($mine, owner(), PaymentMethod::Tunai, 100_000);
    app(PaymentService::class)->record($theirs, owner(), PaymentMethod::Tunai, 50_000);

    foreach (['', $payment->receiptNumber(), '1', 'bud'] as $q) {
        $this->actingAs($this->resepsionis)->get('/receipts?q='.urlencode($q))
            ->assertInertia(fn (Assert $page) => $page->has('receipts.data', 1)->where('receipts.data.0.amount', 100_000));
    }
});

test('piutang hanya memuat yang belum lunas', function () {
    openShift($this->property);
    $reservation = inHouse(roomNumber($this->property, '101'), 1);
    app(StayService::class)->checkOut($reservation, owner(), true);

    $this->actingAs($this->resepsionis)->get('/receivables')
        ->assertInertia(fn (Assert $page) => $page->has('receivables', 1)->where('total', 300_000));

    app(PaymentService::class)->record($reservation->fresh(), owner(), PaymentMethod::Tunai, 300_000);

    $this->actingAs($this->resepsionis)->get('/receivables')
        ->assertInertia(fn (Assert $page) => $page->has('receivables', 0)->where('total', 0));
});
