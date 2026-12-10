<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Papan status kamar. Resepsionis boleh menandai perbaikan/siap di propertinya;
 * kamar di luar jangkauannya tidak ditemukan (global scope pada Room).
 */
class RoomBoardController extends Controller
{
    private const BOOKED = [ReservationStatus::Tentatif, ReservationStatus::Terkonfirmasi];

    public function index(Request $request): Response
    {
        $property = CurrentProperty::get($request);
        $today = CarbonImmutable::today();
        $booked = array_column(self::BOOKED, 'value');

        $rooms = Room::query()
            ->where('property_id', $property?->id)
            ->with('roomType:id,name')
            ->orderBy('floor')
            ->orderByRaw('LENGTH(number)')
            ->orderBy('number')
            ->get();

        // Semua blok aktif yang belum selesai, plus tamu yang lewat tanggal tapi belum check-out.
        $stays = ReservationRoom::query()
            ->where('property_id', $property?->id)
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->where('check_out', '>', $today->toDateString())
                ->orWhereHas('reservation', fn ($r) => $r->where('status', ReservationStatus::Menginap->value)))
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', [...$booked, ReservationStatus::Menginap->value]))
            ->with(['reservation:id,guest_id,status', 'reservation.guest:id,name'])
            ->orderBy('check_in')
            ->get()
            ->groupBy('room_id');

        return Inertia::render('room-board', [
            'rooms' => $rooms->map(function (Room $room) use ($stays, $today): array {
                $own = $stays->get($room->id, collect());
                $inHouse = $own->first(fn (ReservationRoom $s) => $s->reservation->status === ReservationStatus::Menginap);
                $upcoming = $own->filter(fn (ReservationRoom $s) => in_array($s->reservation->status, self::BOOKED, true));
                $arrival = $upcoming->first(fn (ReservationRoom $s) => $s->check_in->lte($today));
                $shown = $inHouse ?? $arrival;

                return [
                    'id' => $room->id,
                    'number' => $room->number,
                    'floor' => $room->floor,
                    'type' => $room->roomType->name,
                    'state' => match (true) {
                        $room->status === RoomStatus::Perbaikan => 'perbaikan',
                        $inHouse !== null => 'terisi',
                        $arrival !== null => 'datang',
                        default => 'kosong',
                    },
                    'guest' => $shown?->reservation->guest->name,
                    'reservation_id' => $shown?->reservation_id,
                    'departing' => $inHouse !== null && $inHouse->check_out->lte($today),
                    'arriving' => $arrival !== null,
                    'upcoming' => $upcoming->count(),
                ];
            })->values(),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $repair = (bool) $request->validate(['repair' => ['required', 'boolean']])['repair'];

        $error = DB::transaction(function () use ($room, $repair): ?string {
            $locked = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($repair && $locked->status === RoomStatus::Terisi) {
                return "Kamar {$locked->number} sedang ditempati. Check-out atau pindahkan tamunya dulu.";
            }

            $target = $repair ? RoomStatus::Perbaikan : RoomStatus::Siap;
            // "Siap" hanya mengakhiri perbaikan, tidak boleh mengosongkan kamar terisi.
            if ($locked->status === $target || (! $repair && $locked->status !== RoomStatus::Perbaikan)) {
                return null;
            }

            $old = $locked->status->value;
            $locked->update(['status' => $target]);

            activity()->performedOn($locked)->event('updated')
                ->withChanges(['old' => ['status' => $old], 'attributes' => ['status' => $target->value]])
                ->log('Status kamar diubah');

            return null;
        });

        return $error
            ? back()->with('error', $error)
            : back()->with('success', $repair ? "Kamar {$room->number} ditandai perbaikan." : "Kamar {$room->number} siap dipakai.");
    }
}
