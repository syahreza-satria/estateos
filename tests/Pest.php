<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Test balapan butuh data yang benar-benar di-commit, bukan transaksi yang di-rollback.
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Concurrency');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Shift;
use App\Models\User;
use App\Services\BookingService;
use App\Services\ShiftService;
use App\Services\StayService;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;

function owner(): User
{
    test()->seed(RoleSeeder::class);

    return User::factory()->create()->assignRole(Role::Owner->value);
}

function receptionist(Property ...$properties): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->create()->assignRole(Role::Resepsionis->value);
    $user->properties()->sync(collect($properties)->pluck('id')->all());

    return $user;
}

function inDays(int $n): CarbonImmutable
{
    return CarbonImmutable::today()->addDays($n);
}

/** Properti dengan satu tipe kamar (Rp 300.000) dan N kamar bernomor 101, 102, ... */
function propertyWithRooms(int $rooms = 3): Property
{
    $property = Property::factory()->create();
    $type = RoomType::factory()->create(['property_id' => $property->id, 'base_rate' => 300_000]);
    for ($i = 1; $i <= $rooms; $i++) {
        Room::factory()->create(['property_id' => $property->id, 'room_type_id' => $type->id, 'number' => (string) (100 + $i)]);
    }

    return $property;
}

function roomNumber(Property $property, string $number): Room
{
    return Room::withoutGlobalScopes()->where('property_id', $property->id)->where('number', $number)->firstOrFail();
}

function book(Room $room, CarbonImmutable $in, CarbonImmutable $out, string $guest = 'Tamu Contoh', ?string $phone = null): Reservation
{
    return app(BookingService::class)->create(
        Property::withoutGlobalScopes()->findOrFail($room->property_id),
        ['name' => $guest, 'phone' => $phone],
        [['room_id' => $room->id, 'check_in' => $in, 'check_out' => $out]],
        ['source' => ReservationSource::WalkIn],
    );
}

/** Shift kasir terbuka; wajib sebelum menerima pembayaran. */
function openShift(Property $property, int $openingCash = 0): Shift
{
    return app(ShiftService::class)->open($property->id, owner(), $openingCash);
}

/** Reservasi terkonfirmasi (sudah ada DP/pembayaran pertama) siap check-in. */
function confirmedStay(Room $room, CarbonImmutable $in, CarbonImmutable $out, string $guest = 'Tamu Contoh'): Reservation
{
    $r = book($room, $in, $out, $guest);
    app(BookingService::class)->transition($r, ReservationStatus::Terkonfirmasi);

    return $r->fresh();
}

/** Check-in langsung (kamar harus siap dan tanggal check-in sudah tiba). */
function inHouse(Room $room, int $nights = 3, string $guest = 'Tamu Contoh'): Reservation
{
    $r = confirmedStay($room, inDays(0), inDays($nights), $guest);
    app(StayService::class)->checkIn($r, owner());

    return $r->fresh();
}
