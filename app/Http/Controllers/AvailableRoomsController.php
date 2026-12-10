<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Kamar properti aktif yang kosong pada rentang tanggal, untuk "Booking baru". */
class AvailableRoomsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ]);

        $property = CurrentProperty::get($request);
        abort_if($property === null, 403);

        $nights = CarbonImmutable::parse($data['check_in'])->diffInDays(CarbonImmutable::parse($data['check_out']));
        if ($nights > StoreReservationRequest::MAX_NIGHTS) {
            return response()->json(['rooms' => []]);
        }

        $taken = DB::table('reservation_room_nights')
            ->where('active_flag', 1)
            ->where('night', '>=', $data['check_in'])
            ->where('night', '<', $data['check_out'])
            ->select('room_id');

        $rooms = Room::query()
            ->where('property_id', $property->id)
            ->where('status', '!=', RoomStatus::Perbaikan->value)
            ->whereNotIn('id', $taken)
            ->with('roomType:id,name,base_rate')
            ->orderByRaw('LENGTH(number)')
            ->orderBy('number')
            ->get();

        return response()->json([
            'rooms' => $rooms->map(fn (Room $r) => [
                'id' => $r->id,
                'number' => $r->number,
                'type' => $r->roomType->name,
                'rate' => $r->roomType->base_rate,
            ])->values(),
        ]);
    }
}
