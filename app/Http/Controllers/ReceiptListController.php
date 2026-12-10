<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Payment;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Cari dan cetak ulang kuitansi properti aktif. Pembayaran yang di-void tetap tampil. */
class ReceiptListController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $property = CurrentProperty::get($request);
        $q = trim((string) $request->query('q', ''));
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $page = Payment::query()
            ->where('property_id', $property?->id)
            ->when($q !== '', function ($query) use ($q): void {
                // "KW-001-000012" atau "12" dicari sebagai nomor; selain itu nama tamu.
                if (preg_match('/^(?:KW-\d+-)?0*(\d{1,9})$/i', $q, $m)) {
                    $query->where('receipt_no', (int) $m[1]);

                    return;
                }
                $like = '%'.addcslashes($q, '\\%_').'%';
                $query->whereHas('reservation', fn ($r) => $r->whereIn('guest_id', Guest::query()->where('name', 'like', $like)->select('id')));
            })
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->with(['reservation:id,guest_id', 'reservation.guest:id,name'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('receipts', [
            'filters' => ['q' => $q, 'from' => $from ?? '', 'to' => $to ?? ''],
            'receipts' => $page->through(fn (Payment $p) => [
                'id' => $p->id,
                'number' => $p->receiptNumber(),
                'reservation_id' => $p->reservation_id,
                'guest' => $p->reservation->guest->name,
                'method' => $p->method->label(),
                'amount' => $p->amount,
                'at' => $p->created_at?->format('d/m/Y H:i'),
                'voided' => $p->isVoided(),
            ]),
        ]);
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            ? CarbonImmutable::parse($value)->toDateString()
            : null;
    }
}
