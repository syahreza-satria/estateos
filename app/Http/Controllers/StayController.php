<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutNeedsApproval;
use App\Exceptions\FolioException;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\RoomUnavailableException;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Services\StayService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StayController extends Controller
{
    public function checkIn(Request $request, Reservation $reservation, StayService $stays): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        try {
            $stays->checkIn($reservation, $request->user());
        } catch (InvalidStatusTransition|FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Check-in berhasil. Biaya kamar tercatat di folio.');
    }

    public function checkOut(Request $request, Reservation $reservation, StayService $stays): RedirectResponse
    {
        Gate::authorize('update', $reservation);
        $accept = $request->boolean('accept_receivable');

        if ($accept) {
            Gate::authorize('approve', $reservation); // hanya owner yang boleh mencatat piutang
        }

        try {
            $stays->checkOut($reservation, $request->user(), $accept);
        } catch (CheckoutNeedsApproval $e) {
            return back()->with('error', $e->getMessage());
        } catch (InvalidStatusTransition|FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $accept ? 'Check-out selesai. Sisa tagihan dicatat sebagai piutang.' : 'Check-out selesai.');
    }

    public function extend(Request $request, ReservationRoom $reservationRoom, StayService $stays): RedirectResponse
    {
        Gate::authorize('update', $reservationRoom->reservation);

        $data = $request->validate(
            ['check_out' => ['required', 'date_format:Y-m-d', 'after:today', 'before:+91 days']],
            [],
            ['check_out' => 'check-out baru'],
        );

        try {
            $stays->extend($reservationRoom, CarbonImmutable::parse($data['check_out']), $request->user());
        } catch (RoomUnavailableException|InvalidStatusTransition $e) {
            return back()->withErrors(['check_out' => $e->getMessage()]);
        }

        return back()->with('success', 'Menginap diperpanjang. Malam tambahan masuk ke folio.');
    }

    public function requestCheckout(Request $request, Reservation $reservation, StayService $stays): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        try {
            $stays->requestCheckoutApproval($reservation, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permintaan persetujuan dikirim ke owner.');
    }
}
