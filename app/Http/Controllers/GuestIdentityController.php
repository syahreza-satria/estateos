<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Identitas tamu. Nomor disimpan terenkripsi dan nomor lengkap hanya ditampilkan ke owner. */
class GuestIdentityController extends Controller
{
    public const TYPES = ['KTP', 'SIM', 'Paspor', 'Lainnya'];

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $data = $request->validate([
            'id_type' => ['required', 'in:'.implode(',', self::TYPES)],
            'id_number' => ['required', 'string', 'max:50'],
        ], [], ['id_type' => 'jenis identitas', 'id_number' => 'nomor identitas']);

        $reservation->guest->update($data);

        // Dicatat tanpa nilainya: nomor identitas tidak boleh masuk log.
        activity()->performedOn($reservation)->event('updated')->log('Identitas tamu dicatat');

        return back()->with('success', 'Identitas tamu disimpan.');
    }
}
