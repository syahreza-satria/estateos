<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Exceptions\FolioException;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\FolioService;
use App\Services\PaymentService;
use App\Services\VoidService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function store(Request $request, Reservation $reservation, PaymentService $payments): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'bank' => ['nullable', 'string', 'max:60'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [], ['method' => 'metode', 'amount' => 'nominal', 'bank' => 'bank', 'proof' => 'bukti']);

        try {
            $payment = $payments->record(
                $reservation,
                $request->user(),
                PaymentMethod::from($data['method']),
                (int) $data['amount'],
                $data['bank'] ?? null,
                $request->file('proof'),
            );
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembayaran diterima. Kuitansi {$payment->receiptNumber()}.");
    }

    /** Kuitansi A4 (PDF). Inline untuk dicetak; ?download=1 untuk mengunduh. */
    public function receipt(Request $request, Payment $payment, FolioService $folio): Response
    {
        $reservation = Reservation::query()->with(['guest', 'property', 'roomStays.room'])->findOrFail($payment->reservation_id);
        Gate::authorize('view', $reservation);

        $pdf = Pdf::loadView('receipts.payment', [
            'payment' => $payment->load('receiver:id,name'),
            'reservation' => $reservation,
            'property' => $reservation->property,
            'summary' => $folio->summary($reservation),
        ])->setPaper('a4');

        $name = 'kuitansi-'.$payment->receiptNumber().'.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    public function proof(Payment $payment): Response
    {
        Gate::authorize('view', Reservation::findOrFail($payment->reservation_id));
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function void(Request $request, Payment $payment, VoidService $voids): RedirectResponse
    {
        Gate::authorize('update', Reservation::findOrFail($payment->reservation_id));
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'alasan']);

        try {
            if ($request->user()->isOwner()) {
                $voids->void($payment, $request->user(), $data['reason']);

                return back()->with('success', 'Pembayaran di-void.');
            }

            $voids->request($payment, $request->user(), $data['reason']);
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan void dikirim ke owner.');
    }

    public function approveVoid(Request $request, Payment $payment, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', Reservation::findOrFail($payment->reservation_id));

        try {
            $voids->approve($payment, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Void pembayaran disetujui.');
    }

    public function rejectVoid(Request $request, Payment $payment, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', Reservation::findOrFail($payment->reservation_id));

        try {
            $voids->reject($payment, $request->user());
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan void ditolak.');
    }
}
