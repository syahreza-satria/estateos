<?php

namespace App\Support;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Services\ShiftService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Ringkasan meja depan di sidebar, untuk properti aktif. */
class DeskSummary
{
    public function __construct(private readonly ShiftService $shifts) {}

    /** @return array<string, mixed> */
    public function for(Property $property): array
    {
        $today = CarbonImmutable::today()->toDateString();
        $shift = $this->shifts->current($property->id);

        $stays = fn (array $statuses) => ReservationRoom::query()
            ->where('property_id', $property->id)
            ->where('is_active', true)
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', $statuses));

        $sold = DB::table('reservation_room_nights')->where('night', $today)->where('active_flag', 1)->select('room_id');

        return [
            'today' => $today,
            'sources' => ReservationSource::options(),
            'shift_open' => $shift !== null,
            'drawer' => $shift ? $this->shifts->summary($shift)['expected'] : null,
            'check_ins' => $stays([ReservationStatus::Tentatif->value, ReservationStatus::Terkonfirmasi->value])
                ->where('check_in', $today)->count(),
            // Termasuk yang sudah lewat tanggalnya tapi belum check-out.
            'check_outs' => $stays([ReservationStatus::Menginap->value])->where('check_out', '<=', $today)->count(),
            'empty_rooms' => Room::query()
                ->where('property_id', $property->id)
                ->where('status', '!=', RoomStatus::Perbaikan->value)
                ->whereNotIn('id', $sold)
                ->count(),
        ];
    }
}
