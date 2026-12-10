<?php

namespace App\Support;

use App\Enums\FolioItemType;
use App\Enums\ReservationStatus;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;

/** Hal yang menunggu persetujuan owner: diskon besar, pengajuan void, check-out belum lunas. */
class ApprovalQueue
{
    /** @return list<array{reservation_id: int, property: string, guest: string, reasons: list<string>}> */
    public static function forOwner(): array
    {
        $byReservation = [];
        $add = function (int $reservationId, string $reason) use (&$byReservation): void {
            $byReservation[$reservationId][] = $reason;
        };

        FolioItem::query()
            ->where('type', FolioItemType::Diskon->value)->whereNull('approved_at')->whereNull('voided_at')
            ->get(['reservation_id', 'amount'])
            ->each(fn (FolioItem $i) => $add($i->reservation_id, 'Diskon Rp '.number_format($i->amount, 0, ',', '.')));

        FolioItem::query()->whereNotNull('void_requested_at')->whereNull('voided_at')
            ->get(['reservation_id', 'description'])
            ->each(fn (FolioItem $i) => $add($i->reservation_id, "Void: {$i->description}"));

        Payment::query()->whereNotNull('void_requested_at')->whereNull('voided_at')
            ->get(['reservation_id', 'receipt_no', 'property_id'])
            ->each(fn (Payment $p) => $add($p->reservation_id, "Void pembayaran {$p->receiptNumber()}"));

        Reservation::query()->where('status', ReservationStatus::Menginap->value)->whereNotNull('checkout_requested_at')
            ->get(['id'])
            ->each(fn (Reservation $r) => $add($r->id, 'Check-out belum lunas'));

        if ($byReservation === []) {
            return [];
        }

        $rows = Reservation::query()
            ->whereIn('id', array_keys($byReservation))
            ->with(['guest:id,name', 'property:id,name'])
            ->get()
            ->map(fn (Reservation $r) => [
                'reservation_id' => $r->id,
                'property' => $r->property->name,
                'guest' => $r->guest->name,
                'reasons' => array_values(array_unique($byReservation[$r->id])),
            ])->all();

        return array_values($rows);
    }
}
