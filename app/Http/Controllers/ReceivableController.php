<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\FolioService;
use App\Support\CurrentProperty;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tamu yang sudah check-out tapi belum lunas. Pelunasan dicatat dari halaman reservasi. */
class ReceivableController extends Controller
{
    public function __invoke(Request $request, FolioService $folio): Response
    {
        $property = CurrentProperty::get($request);

        $rows = Reservation::query()
            ->where('property_id', $property?->id)
            ->where('status', ReservationStatus::CheckOut->value)
            ->where('receivable_amount', '>', 0)
            ->with('guest:id,name,phone')
            ->orderBy('checked_out_at')
            ->get()
            ->map(fn (Reservation $r) => [
                'reservation_id' => $r->id,
                'guest' => $r->guest->name,
                'phone' => $r->guest->phone,
                'checked_out' => $r->checked_out_at?->toDateString(),
                'initial' => $r->receivable_amount,
                'balance' => $folio->summary($r)['balance'],
            ])
            ->where('balance', '>', 0)
            ->values();

        return Inertia::render('receivables', [
            'receivables' => $rows,
            'total' => $rows->sum('balance'),
        ]);
    }
}
