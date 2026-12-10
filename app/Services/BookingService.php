<?php

namespace App\Services;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\RoomUnavailableException;
use App\Models\Guest;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah kamar, tanggal, dan status reservasi.
 * reservation_room_nights dijaga sinkron di sini; UNIQUE(room_id, night, active_flag)
 * di database adalah pengaman terakhir terhadap double booking.
 */
class BookingService
{
    /**
     * @param  array{name: string, phone?: string|null}  $guestData
     * @param  list<array{room_id: int, check_in: CarbonImmutable, check_out: CarbonImmutable}>  $stays
     * @param  array{source: ReservationSource, ota_ref?: string|null, adults?: int, notes?: string|null}  $attributes
     *
     * @throws RoomUnavailableException
     */
    public function create(Property $property, array $guestData, array $stays, array $attributes, ?User $by = null): Reservation
    {
        return DB::transaction(function () use ($property, $guestData, $stays, $attributes, $by): Reservation {
            $guest = $this->findOrCreateGuest($guestData['name'], $guestData['phone'] ?? null);

            $reservation = Reservation::create([
                'property_id' => $property->id,
                'guest_id' => $guest->id,
                'source' => $attributes['source'],
                'ota_ref' => $attributes['source']->isOta() ? ($attributes['ota_ref'] ?? null) : null,
                'status' => ReservationStatus::Tentatif,
                'adults' => $attributes['adults'] ?? 1,
                'notes' => $attributes['notes'] ?? null,
                'created_by' => $by?->id,
            ]);

            foreach ($stays as $stay) {
                $room = Room::query()
                    ->where('property_id', $property->id)
                    ->with('roomType')
                    ->findOrFail($stay['room_id']);

                $this->occupy($reservation, $room, $stay['check_in'], $stay['check_out'], $room->roomType->base_rate);
            }

            return $reservation;
        }, 3);
    }

    /**
     * Pindah kamar dan/atau tanggal. Hanya untuk reservasi tentatif/terkonfirmasi.
     *
     * @throws RoomUnavailableException
     * @throws InvalidStatusTransition
     */
    public function reschedule(ReservationRoom $stay, Room $room, CarbonImmutable $checkIn, CarbonImmutable $checkOut): ReservationRoom
    {
        return DB::transaction(function () use ($stay, $room, $checkIn, $checkOut): ReservationRoom {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($stay->reservation_id);

            if (! $reservation->status->isReschedulable() || ! $stay->is_active) {
                throw new InvalidStatusTransition('Kamar atau tanggal hanya dapat diubah pada reservasi tentatif atau terkonfirmasi.');
            }

            $stay->nights()->delete();

            $roomChanged = $stay->room_id !== $room->id;
            $room->loadMissing('roomType');

            $stay->forceFill([
                'room_id' => $room->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'rate' => $roomChanged ? $room->roomType->base_rate : $stay->rate,
            ])->save();

            $this->assertRoomBookable($room);
            $this->writeNights($stay, $room);

            return $stay;
        }, 3);
    }

    /**
     * Tambah malam untuk tamu yang sedang menginap. Tarif tetap.
     *
     * @return CarbonImmutable tanggal check-out sebelumnya (awal malam tambahan)
     *
     * @throws RoomUnavailableException
     * @throws InvalidStatusTransition
     */
    public function extend(ReservationRoom $stay, CarbonImmutable $checkOut): CarbonImmutable
    {
        return DB::transaction(function () use ($stay, $checkOut): CarbonImmutable {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($stay->reservation_id);
            $fresh = ReservationRoom::query()->lockForUpdate()->findOrFail($stay->id);

            if ($reservation->status !== ReservationStatus::Menginap || ! $fresh->is_active) {
                throw new InvalidStatusTransition('Perpanjangan hanya untuk tamu yang sedang menginap.');
            }
            if ($checkOut->lte($fresh->check_out)) {
                throw new InvalidStatusTransition('Tanggal check-out baru harus setelah '.$fresh->check_out->translatedFormat('j M Y').'.');
            }

            $from = $fresh->check_out;
            $room = Room::query()->findOrFail($fresh->room_id);
            $fresh->update(['check_out' => $checkOut]);
            $this->writeNights($fresh, $room, $from);

            return $from;
        }, 3);
    }

    /**
     * @throws InvalidStatusTransition
     */
    public function transition(Reservation $reservation, ReservationStatus $to): Reservation
    {
        return DB::transaction(function () use ($reservation, $to): Reservation {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (! $locked->status->canTransitionTo($to)) {
                throw InvalidStatusTransition::between($locked->status, $to);
            }

            $locked->update(['status' => $to]);

            if ($to->releasesRoom()) {
                $this->release($locked);
            }

            return $locked;
        }, 3);
    }

    /** Bebaskan semua kamar reservasi (batal / no-show). */
    private function release(Reservation $reservation): void
    {
        $stayIds = $reservation->roomStays()->pluck('id');

        DB::table('reservation_room_nights')
            ->whereIn('reservation_room_id', $stayIds)
            ->update(['active_flag' => null]);

        $reservation->roomStays()->get()->each->update(['is_active' => false]);
    }

    private function occupy(Reservation $reservation, Room $room, CarbonImmutable $checkIn, CarbonImmutable $checkOut, int $rate): ReservationRoom
    {
        $this->assertRoomBookable($room);

        $stay = $reservation->roomStays()->create([
            'property_id' => $reservation->property_id,
            'room_id' => $room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'rate' => $rate,
            'is_active' => true,
        ]);

        $this->writeNights($stay, $room);

        return $stay;
    }

    private function assertRoomBookable(Room $room): void
    {
        if ($room->status->value === 'perbaikan') {
            throw RoomUnavailableException::underRepair($room->number);
        }
    }

    /**
     * @throws RoomUnavailableException
     */
    private function writeNights(ReservationRoom $stay, Room $room, ?CarbonImmutable $from = null): void
    {
        $from ??= $stay->check_in;
        $this->assertFree($room, $from, $stay->check_out);

        $rows = [];
        for ($night = $from; $night->lt($stay->check_out); $night = $night->addDay()) {
            $rows[] = [
                'reservation_room_id' => $stay->id,
                'room_id' => $room->id,
                'night' => $night->toDateString(),
                'active_flag' => 1,
            ];
        }

        try {
            DB::table('reservation_room_nights')->insert($rows);
        } catch (UniqueConstraintViolationException) {
            // Kalah balapan dari transaksi lain yang lolos pengecekan di atas.
            throw RoomUnavailableException::forRoom($room->number, $from, $stay->check_out->subDay());
        }
    }

    /** Pengecekan awal supaya pesan error ramah menyebut tanggal yang bentrok. */
    private function assertFree(Room $room, CarbonImmutable $checkIn, CarbonImmutable $checkOut): void
    {
        $nights = DB::table('reservation_room_nights')
            ->where('room_id', $room->id)
            ->where('active_flag', 1)
            ->where('night', '>=', $checkIn->toDateString())
            ->where('night', '<', $checkOut->toDateString())
            ->orderBy('night')
            ->pluck('night');

        if ($nights->isNotEmpty()) {
            throw RoomUnavailableException::forRoom(
                $room->number,
                CarbonImmutable::parse((string) $nights->first()),
                CarbonImmutable::parse((string) $nights->last()),
            );
        }
    }

    private function findOrCreateGuest(string $name, ?string $phone): Guest
    {
        $name = trim($name);
        $phone = $phone !== null ? preg_replace('/\D+/', '', $phone) : null;
        $phone = $phone === '' ? null : $phone;

        if ($phone !== null) {
            $existing = Guest::query()->accessible()
                ->where('phone', $phone)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return Guest::create(['name' => $name, 'phone' => $phone]);
    }
}
