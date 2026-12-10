<?php

namespace App\Services;

use App\Enums\FolioItemType;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\CheckoutNeedsApproval;
use App\Exceptions\FolioException;
use App\Exceptions\InvalidStatusTransition;
use App\Models\FolioItem;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Check-in dan check-out (menginap <-> folio <-> status kamar). */
class StayService
{
    public function __construct(
        private readonly FolioService $folio,
        private readonly BookingService $bookings,
    ) {}

    /** Perpanjang menginap: kunci malam tambahan dan tagihkan ke folio dengan tarif yang sama. */
    public function extend(ReservationRoom $stay, CarbonImmutable $checkOut, User $by): void
    {
        DB::transaction(function () use ($stay, $checkOut, $by): void {
            $from = $this->bookings->extend($stay, $checkOut);
            $fresh = ReservationRoom::query()->findOrFail($stay->id);

            $this->chargeNights(Reservation::query()->findOrFail($fresh->reservation_id), $fresh, $by, $from);
        }, 3);
    }

    /**
     * Check-in: kamar harus siap, biaya kamar per malam dibuat otomatis dari reservation_rooms.
     *
     * @throws InvalidStatusTransition
     * @throws FolioException
     */
    public function checkIn(Reservation $reservation, User $by): Reservation
    {
        return DB::transaction(function () use ($reservation, $by): Reservation {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (! $locked->status->canTransitionTo(ReservationStatus::Menginap)) {
                throw InvalidStatusTransition::between($locked->status, ReservationStatus::Menginap);
            }

            $stays = $locked->roomStays()->where('is_active', true)->get();
            $today = CarbonImmutable::today();

            $earliest = $stays->min('check_in');
            if ($earliest === null || $earliest->gt($today)) {
                throw new FolioException('Check-in belum bisa dilakukan sebelum tanggal check-in ('.($earliest?->translatedFormat('j M Y') ?? '-').').');
            }
            if ($stays->every(fn (ReservationRoom $s) => $s->check_out->lte($today))) {
                throw new FolioException('Tanggal check-out reservasi ini sudah lewat. Ubah tanggal terlebih dahulu.');
            }

            foreach ($stays as $stay) {
                $room = Room::query()->lockForUpdate()->findOrFail($stay->room_id);
                if ($room->status !== RoomStatus::Siap) {
                    throw new FolioException("Kamar {$room->number} belum bisa dipakai (status: {$room->status->label()}).");
                }
            }

            foreach ($stays as $stay) {
                $this->chargeNights($locked, $stay, $by);
                Room::query()->whereKey($stay->room_id)->update(['status' => RoomStatus::Terisi->value]);
            }

            $property = Property::withoutGlobalScopes()->findOrFail($locked->property_id);
            $locked->update([
                'status' => ReservationStatus::Menginap,
                'checked_in_at' => now(),
                'tax_percent' => $property->tax_percent,
                'service_percent' => $property->service_percent,
                'price_includes_tax' => $property->price_includes_tax,
            ]);

            return $locked;
        }, 3);
    }

    /**
     * Check-out. Folio harus lunas. Jika belum, owner dapat menyetujui dengan $acceptReceivable:
     * sisa dicatat sebagai piutang. Selain owner -> CheckoutNeedsApproval.
     * Check-out sebelum tanggal rencana memangkas malam yang tidak terpakai dan melepas kamar.
     *
     * @throws InvalidStatusTransition
     * @throws CheckoutNeedsApproval
     */
    public function checkOut(Reservation $reservation, User $by, bool $acceptReceivable = false): Reservation
    {
        return DB::transaction(function () use ($reservation, $by, $acceptReceivable): Reservation {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (! $locked->status->canTransitionTo(ReservationStatus::CheckOut)) {
                throw InvalidStatusTransition::between($locked->status, ReservationStatus::CheckOut);
            }

            $today = CarbonImmutable::today();
            foreach ($locked->roomStays()->where('is_active', true)->get() as $stay) {
                $this->trimUnusedNights($stay, $today, $by);
            }

            // Dihitung setelah pemangkasan: malam yang tidak terpakai tidak ditagih.
            $balance = $this->folio->summary($locked)['balance'];
            $receivable = 0;

            if ($balance > 0) {
                if (! $by->isOwner() || ! $acceptReceivable) {
                    throw new CheckoutNeedsApproval($balance); // transaksi (termasuk pemangkasan) dibatalkan
                }
                $receivable = $balance;
            }

            Room::query()
                ->whereIn('id', $locked->roomStays()->where('is_active', true)->pluck('room_id'))
                ->where('status', RoomStatus::Terisi->value) // kamar yang ditandai perbaikan tetap perbaikan
                ->update(['status' => RoomStatus::Siap->value]);

            $locked->update([
                'status' => ReservationStatus::CheckOut,
                'checked_out_at' => now(),
                'checkout_requested_at' => null,
                'checkout_requested_by' => null,
                'receivable_amount' => $receivable,
                'receivable_approved_by' => $receivable > 0 ? $by->id : null,
            ]);

            return $locked;
        }, 3);
    }

    /** Resepsionis meminta owner menyetujui check-out yang belum lunas. */
    public function requestCheckoutApproval(Reservation $reservation, User $by): void
    {
        $locked = Reservation::query()->findOrFail($reservation->id);

        if ($locked->status !== ReservationStatus::Menginap) {
            throw new FolioException('Permintaan persetujuan hanya untuk tamu yang sedang menginap.');
        }

        $locked->update(['checkout_requested_at' => now(), 'checkout_requested_by' => $by->id]);
    }

    private function chargeNights(Reservation $reservation, ReservationRoom $stay, User $by, ?CarbonImmutable $from = null): void
    {
        $room = Room::query()->find($stay->room_id);

        for ($night = $from ?? $stay->check_in; $night->lt($stay->check_out); $night = $night->addDay()) {
            FolioItem::create([
                'property_id' => $reservation->property_id,
                'reservation_id' => $reservation->id,
                'reservation_room_id' => $stay->id,
                'type' => FolioItemType::Kamar,
                'description' => "Kamar {$room?->number} · ".$night->toDateString(),
                'service_date' => $night,
                'amount' => $stay->rate,
                'created_by' => $by->id,
            ]);
        }
    }

    /** Pangkas malam setelah hari ini (minimal 1 malam dari check-in): lepas kamar dan void biaya kamarnya. */
    private function trimUnusedNights(ReservationRoom $stay, CarbonImmutable $today, User $by): void
    {
        $newOut = $today->gt($stay->check_in) ? $today : $stay->check_in->addDay();

        if ($stay->check_out->lte($newOut)) {
            return;
        }

        DB::table('reservation_room_nights')
            ->where('reservation_room_id', $stay->id)
            ->where('night', '>=', $newOut->toDateString())
            ->delete();

        // Disimpan per baris agar void otomatis ini ikut tercatat di audit.
        $unused = FolioItem::query()
            ->where('reservation_room_id', $stay->id)
            ->where('type', FolioItemType::Kamar->value)
            ->whereNull('voided_at')
            ->where('service_date', '>=', $newOut->toDateString())
            ->get();

        foreach ($unused as $item) {
            $item->forceFill([
                'voided_at' => now(),
                'voided_by' => $by->id,
                'void_reason' => 'Check-out lebih awal: malam tidak terpakai',
            ])->save();
        }

        $stay->update(['check_out' => $newOut]);
    }
}
