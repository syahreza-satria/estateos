<?php

namespace Database\Seeders;

use App\Enums\PropertyType;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * 3 properti contoh + 1 owner + 2 resepsionis (kata sandi: "password").
 * Semua nilai (pajak, harga, jumlah kamar) hanya contoh dan bisa diubah lewat master data.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $hotel = $this->property('Hotel Nusantara', PropertyType::Hotel, 'Jl. Merdeka No. 10, Bandung', 5, 10, [
            ['Standard', 2, 450_000],
            ['Deluxe', 2, 650_000],
            ['Suite', 4, 1_200_000],
        ]);
        $melati = $this->property('Guesthouse Melati', PropertyType::Guesthouse, 'Jl. Melati No. 5, Yogyakarta', 3, 10, [
            ['Standard', 2, 250_000],
            ['Family', 4, 400_000],
        ]);
        $kenanga = $this->property('Guesthouse Kenanga', PropertyType::Guesthouse, 'Jl. Kenanga No. 21, Malang', 4, 10, [
            ['Standard', 2, 275_000],
            ['Family', 4, 425_000],
        ]);

        $owner = User::updateOrCreate(['email' => 'owner@estateos.test'], [
            'name' => 'Owner Contoh', 'password' => 'password', 'is_active' => true,
        ]);
        $owner->syncRoles([Role::Owner->value]);

        $rina = User::updateOrCreate(['email' => 'rina@estateos.test'], [
            'name' => 'Rina (Resepsionis)', 'password' => 'password', 'is_active' => true,
        ]);
        $rina->syncRoles([Role::Resepsionis->value]);
        $rina->properties()->sync([$hotel->id]);

        $budi = User::updateOrCreate(['email' => 'budi@estateos.test'], [
            'name' => 'Budi (Resepsionis)', 'password' => 'password', 'is_active' => true,
        ]);
        $budi->syncRoles([Role::Resepsionis->value]);
        $budi->properties()->sync([$melati->id, $kenanga->id]);

        foreach ([$hotel, $melati, $kenanga] as $property) {
            $this->reservations($property);
        }
    }

    /**
     * Reservasi contoh relatif terhadap hari ini (okupansi sekitar 65%), dibuat lewat
     * BookingService supaya aturan anti double booking dan state machine tetap berlaku.
     * Hanya dibuat jika properti belum punya reservasi.
     */
    private function reservations(Property $property): void
    {
        if (Reservation::withoutGlobalScopes()->where('property_id', $property->id)->exists()) {
            return;
        }

        $names = ['Budi Santoso', 'Siti Aminah', 'Agus Pratama', 'Dewi Lestari', 'Hendra Wijaya', 'Rina Kusuma', 'Joko Susilo', 'Maya Putri', 'Andi Saputra', 'Fitri Handayani'];
        $sources = ReservationSource::cases();
        $bookings = app(BookingService::class);
        $today = CarbonImmutable::today();
        mt_srand($property->id * 7919);

        foreach ($property->rooms()->orderBy('number')->get() as $room) {
            $day = mt_rand(-4, 2);
            while ($day < 32) {
                $nights = mt_rand(1, 4);
                if (mt_rand(1, 100) <= 75) {
                    $source = $sources[mt_rand(0, count($sources) - 1)];
                    $reservation = $bookings->create(
                        $property,
                        ['name' => $names[mt_rand(0, count($names) - 1)], 'phone' => '08'.mt_rand(1000000000, 9999999999)],
                        [['room_id' => $room->id, 'check_in' => $today->addDays($day), 'check_out' => $today->addDays($day + $nights)]],
                        ['source' => $source, 'ota_ref' => $source->isOta() ? strtoupper($source->value).'-'.mt_rand(100000, 999999) : null],
                    );

                    $path = match (true) {
                        $day + $nights <= 0 => [ReservationStatus::Terkonfirmasi, ReservationStatus::Menginap, ReservationStatus::CheckOut],
                        $day <= 0 => [ReservationStatus::Terkonfirmasi, ReservationStatus::Menginap],
                        mt_rand(0, 1) === 1 => [ReservationStatus::Terkonfirmasi],
                        default => [],
                    };
                    foreach ($path as $status) {
                        $bookings->transition($reservation, $status);
                    }
                }
                $day += $nights + mt_rand(0, 2);
            }
        }
    }

    /**
     * @param  list<array{0: string, 1: int, 2: int}>  $types  [nama, kapasitas, harga dasar]
     */
    private function property(
        string $name,
        PropertyType $type,
        string $address,
        int $floors,
        int $roomsPerFloor,
        array $types,
    ): Property {
        $property = Property::updateOrCreate(['name' => $name], [
            'type' => $type,
            'address' => $address,
            'checkin_time' => '14:00',
            'checkout_time' => '12:00',
            'tax_percent' => 10,
            'service_percent' => 0,
            'price_includes_tax' => true,
            'is_active' => true,
        ]);

        $roomTypes = collect($types)->map(fn (array $t) => $property->roomTypes()->updateOrCreate(
            ['name' => $t[0]],
            ['capacity' => $t[1], 'base_rate' => $t[2]],
        ))->values();

        for ($floor = 1; $floor <= $floors; $floor++) {
            for ($i = 1; $i <= $roomsPerFloor; $i++) {
                // Tipe termahal di kamar-kamar terakhir tiap lantai.
                $typeIndex = match (true) {
                    $i <= 6 => 0,
                    $i <= 9 => min(1, $roomTypes->count() - 1),
                    default => $roomTypes->count() - 1,
                };
                $property->rooms()->updateOrCreate(
                    ['number' => (string) ($floor * 100 + $i)],
                    ['room_type_id' => $roomTypes[$typeIndex]->id, 'floor' => $floor, 'status' => 'siap'],
                );
            }
        }

        return $property;
    }
}
