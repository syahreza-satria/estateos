<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\RoomUnavailableException;
use App\Http\Requests\RescheduleStayRequest;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReservationRoomController extends Controller
{
    public function update(RescheduleStayRequest $request, ReservationRoom $reservationRoom, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('update', $reservationRoom->reservation);

        $room = Room::query()->findOrFail((int) $request->input('room_id'));

        try {
            $bookings->reschedule($reservationRoom, $room, $request->checkIn(), $request->checkOut());
        } catch (RoomUnavailableException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()]);
        } catch (InvalidStatusTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Kamar dan tanggal diperbarui.');
    }
}
