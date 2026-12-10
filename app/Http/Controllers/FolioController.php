<?php

namespace App\Http\Controllers;

use App\Enums\FolioItemType;
use App\Exceptions\FolioException;
use App\Models\FolioItem;
use App\Models\Reservation;
use App\Services\FolioService;
use App\Services\VoidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FolioController extends Controller
{
    public function store(Request $request, Reservation $reservation, FolioService $folio): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $data = $request->validate([
            'type' => ['required', 'in:'.FolioItemType::Tambahan->value.','.FolioItemType::Diskon->value],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
        ], [], ['description' => 'keterangan', 'amount' => 'nominal']);

        try {
            if ($data['type'] === FolioItemType::Diskon->value) {
                $item = $folio->addDiscount($reservation, $request->user(), $data['description'], (int) $data['amount']);

                return back()->with('success', $item->approved_at
                    ? 'Diskon dicatat.'
                    : 'Diskon melebihi batas dan menunggu persetujuan owner. Belum mengurangi tagihan.');
            }

            $folio->addCharge($reservation, $request->user(), $data['description'], (int) $data['amount']);
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Biaya tambahan dicatat.');
    }

    public function approve(Request $request, FolioItem $folioItem, FolioService $folio): RedirectResponse
    {
        Gate::authorize('approve', Reservation::findOrFail($folioItem->reservation_id));

        try {
            $folio->approveDiscount($folioItem, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Diskon disetujui.');
    }

    /** Owner: void langsung. Resepsionis: mengajukan void untuk disetujui owner. */
    public function void(Request $request, FolioItem $folioItem, VoidService $voids): RedirectResponse
    {
        Gate::authorize('update', Reservation::findOrFail($folioItem->reservation_id));
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'alasan']);

        try {
            if ($request->user()->isOwner()) {
                $voids->void($folioItem, $request->user(), $data['reason']);

                return back()->with('success', 'Baris di-void.');
            }

            $voids->request($folioItem, $request->user(), $data['reason']);
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan void dikirim ke owner.');
    }

    public function approveVoid(Request $request, FolioItem $folioItem, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', Reservation::findOrFail($folioItem->reservation_id));

        try {
            $voids->approve($folioItem, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Void disetujui.');
    }

    public function rejectVoid(Request $request, FolioItem $folioItem, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', Reservation::findOrFail($folioItem->reservation_id));

        try {
            $voids->reject($folioItem, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan void ditolak.');
    }
}
