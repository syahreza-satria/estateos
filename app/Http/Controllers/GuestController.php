<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar tamu. Resepsionis hanya melihat tamu yang punya reservasi di propertinya,
 * dan riwayatnya pun hanya dari properti itu.
 */
class GuestController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $page = Guest::query()
            ->accessible()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.addcslashes($q, '\\%_').'%';
                $digits = Guest::normalizePhone($q);
                $query->where(fn ($w) => $w
                    ->where('name', 'like', $like)
                    ->when($digits, fn ($o) => $o->orWhere('phone', 'like', "%{$digits}%")));
            })
            ->withCount('reservations')
            ->withMax('stays', 'check_in')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('guests/index', [
            'filters' => ['q' => $q],
            'guests' => $page->through(fn (Guest $g) => [
                'id' => $g->id,
                'name' => $g->name,
                'phone' => $g->phone,
                'reservations' => (int) $g->getAttribute('reservations_count'),
                'last_check_in' => $g->getAttribute('stays_max_check_in') !== null
                    ? substr((string) $g->getAttribute('stays_max_check_in'), 0, 10)
                    : null,
            ]),
        ]);
    }

    public function show(int $guest): Response
    {
        $guest = Guest::query()->accessible()->findOrFail($guest);

        $history = Reservation::query()
            ->where('guest_id', $guest->id)
            ->with(['property:id,name', 'roomStays.room:id,number'])
            ->latest('id')
            ->limit(50)
            ->get();

        return Inertia::render('guests/show', [
            'guest' => ['id' => $guest->id, 'name' => $guest->name, 'phone' => $guest->phone],
            'reservations' => $history->map(fn (Reservation $r) => [
                'id' => $r->id,
                'property' => $r->property?->name,
                'status' => $r->status->value,
                'rooms' => $r->roomStays->map(fn (ReservationRoom $s) => [
                    'number' => $s->room->number,
                    'check_in' => $s->check_in->toDateString(),
                    'check_out' => $s->check_out->toDateString(),
                ])->values(),
            ])->values(),
        ]);
    }
}
