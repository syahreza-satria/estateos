<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Reservation;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReservationStatusController extends Controller
{
    /** Status yang dapat diubah lewat endpoint ini di M2; terkonfirmasi otomatis lewat pembayaran pertama, check-in/out lewat StayController. */
    private const ALLOWED = [ReservationStatus::Batal, ReservationStatus::NoShow];

    public function update(Request $request, Reservation $reservation, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (ReservationStatus $s) => $s->value, self::ALLOWED))],
        ]);
        $to = ReservationStatus::from($data['status']);

        try {
            $bookings->transition($reservation, $to);
        } catch (InvalidStatusTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status reservasi diubah menjadi {$to->label()}.");
    }
}
