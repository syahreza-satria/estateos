<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\ReservationRoom;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $property = CurrentProperty::get($request);
        $today = CarbonImmutable::today()->toDateString();

        $base = fn () => ReservationRoom::query()
            ->where('property_id', $property?->id)
            ->where('is_active', true)
            ->with(['room:id,number', 'reservation:id,guest_id,status,source', 'reservation.guest:id,name,phone']);

        $row = fn (ReservationRoom $s) => [
            'reservation_id' => $s->reservation_id,
            'room' => $s->room->number,
            'guest' => $s->reservation->guest->name,
            'phone' => $s->reservation->guest->phone,
            'status' => $s->reservation->status->value,
            'check_in' => $s->check_in->toDateString(),
            'check_out' => $s->check_out->toDateString(),
        ];

        return Inertia::render('today', [
            'today' => $today,
            'checkIns' => $property ? $base()
                ->where('check_in', $today)
                ->whereHas('reservation', fn ($q) => $q->whereIn('status', [ReservationStatus::Tentatif->value, ReservationStatus::Terkonfirmasi->value]))
                ->get()->map($row)->values() : [],
            'checkOuts' => $property ? $base()
                ->where('check_out', $today)
                ->whereHas('reservation', fn ($q) => $q->where('status', ReservationStatus::Menginap->value))
                ->get()->map($row)->values() : [],
        ]);
    }
}
