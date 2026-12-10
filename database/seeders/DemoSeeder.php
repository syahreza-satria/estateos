<?php

namespace Database\Seeders;

use App\Enums\DepositMethod;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BookingService;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\ShiftService;
use App\Services\StayService;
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

        // Data contoh tidak perlu memenuhi log audit.
        activity()->withoutLogging(function () use ($hotel, $melati, $kenanga, $rina, $budi, $owner): void {
            foreach ([[$hotel, $rina], [$melati, $budi], [$kenanga, $budi]] as [$property, $staff]) {
                $this->reservations($property, $staff, $owner);
            }
        });
    }

    /**
     * Reservasi contoh sejak dua minggu lalu sampai sebulan ke depan (okupansi sekitar 65%),
     * dibuat lewat service yang sama dengan aplikasi supaya folio, pembayaran, dan kas konsisten.
     * Hanya dibuat jika properti belum punya reservasi.
     */
    private function reservations(Property $property, User $staff, User $owner): void
    {
        if (Reservation::withoutGlobalScopes()->where('property_id', $property->id)->exists()) {
            return;
        }

        $names = ['Budi Santoso', 'Siti Aminah', 'Agus Pratama', 'Dewi Lestari', 'Hendra Wijaya', 'Rina Kusuma', 'Joko Susilo', 'Maya Putri', 'Andi Saputra', 'Fitri Handayani'];
        $sources = ReservationSource::cases();
        $bookings = app(BookingService::class);
        $today = CarbonImmutable::today();
        $past = [];
        mt_srand($property->id * 7919);

        foreach ($property->rooms()->orderBy('number')->get() as $room) {
            $day = mt_rand(-14, -10);
            while ($day < 32) {
                $nights = mt_rand(1, 4);
                if (mt_rand(1, 100) <= 75) {
                    $source = $sources[mt_rand(0, count($sources) - 1)];
                    $checkIn = $today->addDays($day);
                    $checkOut = $today->addDays($day + $nights);
                    $reservation = $bookings->create(
                        $property,
                        ['name' => $names[mt_rand(0, count($names) - 1)], 'phone' => '08'.mt_rand(1000000000, 9999999999)],
                        [['room_id' => $room->id, 'check_in' => $checkIn, 'check_out' => $checkOut]],
                        ['source' => $source, 'ota_ref' => $source->isOta() ? strtoupper($source->value).'-'.mt_rand(100000, 999999) : null],
                        $staff,
                    );

                    // Sudah datang, datang hari ini (siap dicoba check-in), atau sebagian booking mendatang.
                    if ($day <= 0 || mt_rand(0, 1) === 1) {
                        $bookings->transition($reservation, ReservationStatus::Terkonfirmasi);
                    }
                    if ($day < 0) {
                        $past[] = ['reservation' => $reservation, 'in' => $checkIn, 'out' => $checkOut];
                    }
                }
                $day += $nights + mt_rand(0, 2);
            }
        }

        $this->operate($property, $staff, $owner, $past, $today);
    }

    /**
     * Jalankan hari-hari yang sudah lewat secara berurutan: buka shift, check-out, check-in,
     * terima pembayaran, setor, tutup shift. Kedatangan dan kepulangan hari ini sengaja
     * dibiarkan agar bisa dicoba sendiri.
     *
     * @param  list<array{reservation: Reservation, in: CarbonImmutable, out: CarbonImmutable}>  $stays
     */
    private function operate(Property $property, User $staff, User $owner, array $stays, CarbonImmutable $today): void
    {
        if ($stays === []) {
            return;
        }

        $shifts = app(ShiftService::class);
        $stayService = app(StayService::class);
        $folio = app(FolioService::class);
        $first = min(array_column($stays, 'in'));

        try {
            for ($day = $first; $day->lt($today); $day = $day->addDay()) {
                CarbonImmutable::setTestNow($day->setTime(13, 0));
                $shift = $shifts->open($property->id, $staff, 500_000);

                foreach ($stays as $stay) {
                    if ($stay['out']->equalTo($day)) {
                        $this->pay($stay['reservation'], $staff, $folio->summary($stay['reservation']->refresh())['balance']);
                        $stayService->checkOut($stay['reservation'], $staff);
                    }
                }

                foreach ($stays as $stay) {
                    if ($stay['in']->equalTo($day)) {
                        $stayService->checkIn($stay['reservation'], $staff);
                        $balance = $folio->summary($stay['reservation']->refresh())['balance'];
                        // Sebagian tamu baru membayar separuh, sisanya saat check-out.
                        $this->pay($stay['reservation'], $staff, mt_rand(1, 100) <= 30 ? intdiv($balance, 2) : $balance);
                    }
                }

                $cash = $shifts->summary($shift)['expected'] - $shift->opening_cash;
                if ($cash > 0) {
                    $deposit = $shifts->addDeposit($shift, $staff, $cash, DepositMethod::Tunai, $owner->name);
                    // Setoran dua hari terakhir belum dikonfirmasi owner.
                    if ($day->lt($today->subDays(2))) {
                        $shifts->confirmDeposit($deposit, $owner);
                    }
                }

                CarbonImmutable::setTestNow($day->setTime(22, 0));
                $shifts->close($shift, $staff, $shifts->summary($shift)['expected']);
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    private function pay(Reservation $reservation, User $staff, int $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        $methods = [PaymentMethod::Tunai, PaymentMethod::Tunai, PaymentMethod::Qris, PaymentMethod::Transfer];
        $method = $methods[mt_rand(0, count($methods) - 1)];

        app(PaymentService::class)->record($reservation, $staff, $method, $amount, $method === PaymentMethod::Transfer ? 'BCA' : null);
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
