<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Perbaikan nama dan nomor HP tamu. Satu data tamu bisa dipakai beberapa reservasi,
 * jadi perubahannya berlaku di semuanya.
 */
class GuestContactController extends Controller
{
    private const LABELS = ['name' => 'nama', 'phone' => 'nomor HP'];

    /** Dari halaman reservasi. */
    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        return $this->save($request, $reservation->guest, $reservation);
    }

    /** Dari halaman tamu. */
    public function updateGuest(Request $request, int $guest): RedirectResponse
    {
        $guest = Guest::query()->accessible()->findOrFail($guest);

        return $this->save($request, $guest, $guest);
    }

    private function save(Request $request, Guest $guest, Model $subject): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{6,20}$/'],
        ], ['phone.regex' => 'Nomor HP tidak valid.'], ['name' => 'nama tamu', 'phone' => 'nomor HP']);

        $guest->fill(['name' => trim($data['name']), 'phone' => Guest::normalizePhone($data['phone'] ?? null)]);

        $changes = ['old' => [], 'attributes' => []];
        foreach (array_keys($guest->getDirty()) as $field) {
            $changes['old'][self::LABELS[$field]] = $guest->getOriginal($field);
            $changes['attributes'][self::LABELS[$field]] = $guest->getAttribute($field);
        }

        if ($changes['attributes'] !== []) {
            $guest->save();
            activity()->performedOn($subject)->event('updated')->withChanges($changes)->log('Data tamu diubah');
        }

        return back()->with('success', 'Data tamu disimpan.');
    }
}
