<?php

namespace App\Services;

use App\Enums\FolioItemType;
use App\Enums\ReservationStatus;
use App\Exceptions\FolioException;
use App\Models\FolioItem;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan folio dan pencatatan biaya/diskon. Semua uang bigint Rupiah.
 *
 * Rumus (n = tagihan setelah diskon):
 *   - service = n x service%
 *   - harga TERMASUK pajak : pajak = bagian pajak di dalam n (n x t / (100 + t)); total = n + service
 *   - harga BELUM termasuk : pajak = (n + service) x t%; total = n + service + pajak
 * Pembulatan setengah ke atas per komponen, dalam basis poin (tanpa float).
 */
class FolioService
{
    /** Status yang folio-nya masih boleh diubah. */
    private const EDITABLE = [ReservationStatus::Tentatif, ReservationStatus::Terkonfirmasi, ReservationStatus::Menginap];

    /**
     * @return array{
     *   room_lines: list<array{reservation_room_id: int, description: string, nights: int, rate: int, amount: int}>,
     *   items: Collection<int, FolioItem>,
     *   room_total: int, extra_total: int, gross: int, discount_total: int, pending_discount_total: int,
     *   subtotal: int, service: int, tax: int, tax_included: bool, total: int, paid: int, balance: int,
     *   discount_limit: int, discount_free: int,
     * }
     */
    public function summary(Reservation $reservation): array
    {
        $property = Property::withoutGlobalScopes()->findOrFail($reservation->property_id);
        $roomLines = $this->roomLines($reservation);

        $items = FolioItem::query()
            ->where('reservation_id', $reservation->id)
            ->whereIn('type', [FolioItemType::Tambahan->value, FolioItemType::Diskon->value])
            ->with('creator:id,name')
            ->orderBy('id')
            ->get();

        $roomTotal = (int) array_sum(array_column($roomLines, 'amount'));
        $extraTotal = (int) $items->filter(fn (FolioItem $i) => $i->type === FolioItemType::Tambahan && ! $i->isVoided())->sum('amount');
        $discountTotal = (int) $items->filter(fn (FolioItem $i) => $i->type === FolioItemType::Diskon && ! $i->isVoided() && $i->approved_at !== null)->sum('amount');
        $pending = (int) $items->filter(fn (FolioItem $i) => $i->isPendingApproval())->sum('amount');

        $gross = $roomTotal + $extraTotal;
        $net = max(0, $gross - $discountTotal);

        // Setelah check-in tarif dikunci di reservasi; sebelumnya mengikuti pengaturan properti.
        $serviceBp = Money::basisPoints($reservation->service_percent ?? $property->service_percent);
        $taxBp = Money::basisPoints($reservation->tax_percent ?? $property->tax_percent);
        $includesTax = (bool) ($reservation->price_includes_tax ?? $property->price_includes_tax);

        $service = Money::percentOf($net, $serviceBp);
        if ($includesTax) {
            $tax = Money::taxInside($net, $taxBp);
            $total = $net + $service;
        } else {
            $tax = Money::percentOf($net + $service, $taxBp);
            $total = $net + $service + $tax;
        }

        $paid = (int) $reservation->payments()->whereNull('voided_at')->sum('amount');
        $limit = Money::percentOf($gross, Money::basisPoints($property->discount_limit_percent));
        $committed = $discountTotal + $pending;

        return [
            'room_lines' => $roomLines,
            'items' => $items,
            'room_total' => $roomTotal,
            'extra_total' => $extraTotal,
            'gross' => $gross,
            'discount_total' => $discountTotal,
            'pending_discount_total' => $pending,
            'subtotal' => $net,
            'service' => $service,
            'tax' => $tax,
            'tax_included' => $includesTax,
            'total' => $total,
            'paid' => $paid,
            'balance' => $total - $paid,
            'discount_limit' => $limit,
            'discount_free' => max(0, $limit - $committed),
        ];
    }

    /** Biaya tambahan manual (hanya saat tamu menginap). */
    public function addCharge(Reservation $reservation, User $by, string $description, int $amount): FolioItem
    {
        return DB::transaction(function () use ($reservation, $by, $description, $amount): FolioItem {
            $locked = $this->lock($reservation);

            if ($locked->status !== ReservationStatus::Menginap) {
                throw new FolioException('Biaya tambahan hanya dapat dicatat saat tamu sedang menginap.');
            }

            return $this->create($locked, $by, FolioItemType::Tambahan, $this->description($description), $amount, approved: true);
        });
    }

    /**
     * Diskon wajib beralasan. Melewati batas properti -> menunggu persetujuan owner
     * dan belum mengurangi tagihan sampai disetujui.
     */
    public function addDiscount(Reservation $reservation, User $by, string $reason, int $amount): FolioItem
    {
        return DB::transaction(function () use ($reservation, $by, $reason, $amount): FolioItem {
            $locked = $this->lock($reservation);
            $this->assertEditable($locked);
            $reason = $this->description($reason, 'Alasan diskon wajib diisi.');

            $s = $this->summary($locked);
            $committed = $s['discount_total'] + $s['pending_discount_total'];

            if ($committed + $amount > $s['gross']) {
                throw new FolioException('Diskon melebihi total tagihan kamar dan biaya tambahan.');
            }

            $needsApproval = ! $by->isOwner() && $amount > $s['discount_free'];

            return $this->create($locked, $by, FolioItemType::Diskon, $reason, $amount, approved: ! $needsApproval, approver: $by->isOwner() ? $by : null);
        });
    }

    public function approveDiscount(FolioItem $item, User $owner): FolioItem
    {
        if (! $owner->isOwner()) {
            throw new FolioException('Hanya owner yang dapat menyetujui diskon.');
        }

        return DB::transaction(function () use ($item, $owner): FolioItem {
            $reservation = $this->lock(Reservation::query()->findOrFail($item->reservation_id));
            $fresh = FolioItem::query()->lockForUpdate()->findOrFail($item->id);

            if (! $fresh->isPendingApproval()) {
                throw new FolioException('Diskon ini tidak menunggu persetujuan.');
            }
            $this->assertEditable($reservation);

            $s = $this->summary($reservation);
            if ($s['gross'] < $s['discount_total'] + $fresh->amount) {
                throw new FolioException('Diskon melebihi total tagihan saat ini.');
            }

            $fresh->forceFill(['approved_at' => now(), 'approved_by' => $owner->id])->save();

            return $fresh;
        });
    }

    public function assertEditable(Reservation $reservation): void
    {
        if (! in_array($reservation->status, self::EDITABLE, true)) {
            throw new FolioException("Folio reservasi berstatus {$reservation->status->label()} tidak dapat diubah.");
        }
    }

    private function create(Reservation $reservation, User $by, FolioItemType $type, string $description, int $amount, bool $approved, ?User $approver = null): FolioItem
    {
        if ($amount <= 0) {
            throw new FolioException('Nominal harus lebih dari nol.');
        }

        return FolioItem::create([
            'property_id' => $reservation->property_id,
            'reservation_id' => $reservation->id,
            'type' => $type,
            'description' => $description,
            'amount' => $amount,
            'created_by' => $by->id,
            'approved_at' => $approved && $type === FolioItemType::Diskon ? now() : null,
            'approved_by' => $approver?->id,
        ]);
    }

    private function description(string $text, string $message = 'Keterangan wajib diisi.'): string
    {
        $text = trim($text);
        if ($text === '') {
            throw new FolioException($message);
        }

        return mb_substr($text, 0, 255);
    }

    private function lock(Reservation $reservation): Reservation
    {
        return Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
    }

    /**
     * Biaya kamar per kamar. Setelah check-in dibaca dari folio_items (hasil generate otomatis);
     * sebelum itu diproyeksikan dari reservation_rooms yang aktif.
     *
     * @return list<array{reservation_room_id: int, description: string, nights: int, rate: int, amount: int}>
     */
    private function roomLines(Reservation $reservation): array
    {
        $stays = $reservation->roomStays()->with('room:id,number')->get();

        if (in_array($reservation->status, [ReservationStatus::Menginap, ReservationStatus::CheckOut], true)) {
            $charged = FolioItem::query()
                ->where('reservation_id', $reservation->id)
                ->where('type', FolioItemType::Kamar->value)
                ->whereNull('voided_at')
                ->get()
                ->groupBy('reservation_room_id');

            return array_values($stays->filter(fn ($s) => $charged->has($s->id))->map(function ($s) use ($charged): array {
                $rows = $charged[$s->id];

                return $this->line($s->id, $s->room->number, $rows->count(), (int) $rows->first()->amount, (int) $rows->sum('amount'));
            })->all());
        }

        if ($reservation->status->isReschedulable()) {
            return array_values($stays->where('is_active', true)->map(
                fn ($s): array => $this->line($s->id, $s->room->number, $s->nightsCount(), $s->rate, $s->rate * $s->nightsCount())
            )->all());
        }

        return [];
    }

    /** @return array{reservation_room_id: int, description: string, nights: int, rate: int, amount: int} */
    private function line(int $stayId, string $room, int $nights, int $rate, int $amount): array
    {
        return [
            'reservation_room_id' => $stayId,
            'description' => "Kamar {$room}",
            'nights' => $nights,
            'rate' => $rate,
            'amount' => $amount,
        ];
    }
}
