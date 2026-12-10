<?php

namespace App\Services;

use App\Enums\FolioItemType;
use App\Enums\PaymentMethod;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomRepairPeriod;
use App\Models\Shift;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Angka laporan dan dashboard.
 *
 * Pendapatan   : nilai menginap per tanggal malamnya (kamar + tambahan - diskon), harga apa adanya.
 * Uang diterima: pembayaran per tanggal bayar, dikurangi void pada tanggal void.
 * ADR/RevPAR   : pendapatan kamar setelah diskon, TANPA pajak dan service.
 * Tersedia     : kamar yang sudah ada pada tanggal itu dan tidak perbaikan (kamar terjual selalu dihitung).
 *
 * Diskon (per reservasi) dibagi proporsional ke malam-malam kamar; sisanya ke biaya tambahan.
 */
class ReportService
{
    private const METRICS = [
        'available', 'sold', 'room', 'extra', 'discount', 'revenue', 'room_net', 'service', 'tax',
        'received', 'cash_received', 'expenses',
    ];

    public function __construct(private readonly FolioService $folio) {}

    /**
     * @param  Collection<int, Property>  $properties
     * @return array{
     *   from: string, to: string,
     *   properties: list<array<string, mixed>>, total: array<string, mixed>, daily: list<array<string, mixed>>,
     *   methods: array<string, int>, voids: list<array<string, mixed>>,
     *   receivables: list<array<string, mixed>>, shift_differences: list<array<string, mixed>>
     * }
     */
    public function report(Collection $properties, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $dates = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        $byDate = array_fill_keys($dates, []);
        $methods = [];
        $rows = [];

        foreach ($properties as $property) {
            $perDay = $this->days($property, $dates, $methods);

            foreach ($perDay as $date => $values) {
                $byDate[$date][] = $values;
            }

            $rows[] = ['property_id' => $property->id, 'name' => $property->name, ...$this->withRatios($this->sum(array_values($perDay)))];
        }

        $total = $this->sum($rows);

        $ids = array_values($properties->pluck('id')->all());
        $names = $properties->pluck('name', 'id');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'properties' => $rows,
            'total' => $this->withRatios($total),
            'daily' => array_map(
                fn (string $date) => ['date' => $date, ...$this->withRatios($this->sum($byDate[$date]))],
                $dates,
            ),
            'methods' => $methods,
            'voids' => $this->voids($ids, $names, $from, $to),
            'receivables' => $this->receivables($ids, $names, $to),
            'shift_differences' => $this->shiftDifferences($ids, $names, $from, $to),
        ];
    }

    /**
     * @param  array<array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function sum(array $rows): array
    {
        $total = [];
        foreach (self::METRICS as $metric) {
            $total[$metric] = (int) array_sum(array_column($rows, $metric));
        }

        return $total;
    }

    /**
     * @param  list<string>  $dates
     * @param  array<string, int>  $methods
     * @return array<string, array<string, int>>
     */
    private function days(Property $property, array $dates, array &$methods): array
    {
        $first = $dates[0];
        $last = $dates[count($dates) - 1];
        $start = "{$first} 00:00:00";
        $end = "{$last} 23:59:59";
        $days = array_fill_keys($dates, array_fill_keys(self::METRICS, 0));

        $sold = $this->addRevenue($property, $days, $first, $last);
        $this->addAvailability($property, $days, $sold);

        // Uang diterima: masuk pada tanggal bayar, keluar lagi pada tanggal void.
        $payments = Payment::query()
            ->where('property_id', $property->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$start, $end])->orWhereBetween('voided_at', [$start, $end]))
            ->get();

        foreach ($payments as $payment) {
            $movements = [
                [$payment->created_at?->toDateString(), $payment->amount],
                [$payment->voided_at?->toDateString(), -$payment->amount],
            ];
            foreach ($movements as [$date, $amount]) {
                if ($date === null || ! isset($days[$date])) {
                    continue;
                }
                $days[$date]['received'] += $amount;
                if ($payment->method === PaymentMethod::Tunai) {
                    $days[$date]['cash_received'] += $amount;
                }
                $label = $payment->method->label();
                $methods[$label] = ($methods[$label] ?? 0) + $amount;
            }
        }

        $expenses = CashExpense::query()
            ->where('property_id', $property->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$start, $end])->orWhereBetween('voided_at', [$start, $end]))
            ->get();

        foreach ($expenses as $expense) {
            $created = $expense->created_at?->toDateString();
            $voided = $expense->voided_at?->toDateString();
            if ($created !== null && isset($days[$created])) {
                $days[$created]['expenses'] += $expense->amount;
            }
            if ($voided !== null && isset($days[$voided])) {
                $days[$voided]['expenses'] -= $expense->amount;
            }
        }

        return $days;
    }

    /**
     * @param  array<string, array<string, int>>  $days
     * @return array<string, array<int, true>> kamar terjual per tanggal
     */
    private function addRevenue(Property $property, array &$days, string $first, string $last): array
    {
        $inRange = FolioItem::query()
            ->where('property_id', $property->id)
            ->whereNull('voided_at')
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('type', FolioItemType::Kamar->value)->whereBetween('service_date', [$first, $last]))
                ->orWhere(fn ($w) => $w->where('type', FolioItemType::Tambahan->value)->whereBetween('created_at', ["{$first} 00:00:00", "{$last} 23:59:59"])))
            ->pluck('reservation_id')
            ->unique();

        if ($inRange->isEmpty()) {
            return [];
        }

        $reservations = Reservation::query()->whereIn('id', $inRange)->get()->keyBy('id');
        $items = FolioItem::query()->whereIn('reservation_id', $inRange)->whereNull('voided_at')->orderBy('service_date')->orderBy('id')->get();
        $stayRooms = Reservation::query()->whereIn('id', $inRange)->with('roomStays')->get()
            ->flatMap->roomStays->pluck('room_id', 'id');

        $sold = [];

        foreach ($items->groupBy('reservation_id') as $reservationId => $group) {
            $reservation = $reservations[$reservationId];
            $nights = $group->where('type', FolioItemType::Kamar)->values();
            $extras = $group->where('type', FolioItemType::Tambahan)->values();
            $discount = (int) $group->filter(fn (FolioItem $i) => $i->type === FolioItemType::Diskon && $i->approved_at !== null)->sum('amount');

            $toRooms = min($discount, (int) $nights->sum('amount'));
            $roomShares = Money::allocate($toRooms, array_values($nights->pluck('amount')->all()));
            $extraShares = Money::allocate(
                min($discount - $toRooms, (int) $extras->sum('amount')),
                array_values($extras->pluck('amount')->all()),
            );

            $includes = (bool) ($reservation->price_includes_tax ?? $property->price_includes_tax);
            $taxBp = Money::basisPoints($reservation->tax_percent ?? $property->tax_percent);
            $serviceBp = Money::basisPoints($reservation->service_percent ?? $property->service_percent);

            $add = function (string $date, string $kind, int $gross, int $share) use (&$days, $includes, $taxBp, $serviceBp): void {
                $amount = $gross - $share;
                $service = Money::percentOf($amount, $serviceBp);
                $tax = $includes ? Money::taxInside($amount, $taxBp) : Money::percentOf($amount + $service, $taxBp);

                $days[$date][$kind] += $amount;
                $days[$date]['discount'] += $share;
                $days[$date]['revenue'] += $amount;
                $days[$date]['service'] += $service;
                $days[$date]['tax'] += $tax;
                if ($kind === 'room') {
                    $days[$date]['room_net'] += $includes ? $amount - $tax : $amount;
                }
            };

            foreach ($nights as $i => $night) {
                $date = (string) $night->service_date?->toDateString();
                if (isset($days[$date])) {
                    $add($date, 'room', $night->amount, $roomShares[$i]);
                    $sold[$date][(int) $stayRooms[$night->reservation_room_id]] = true;
                }
            }

            foreach ($extras as $i => $extra) {
                $date = (string) $extra->created_at?->toDateString();
                if (isset($days[$date])) {
                    $add($date, 'extra', $extra->amount, $extraShares[$i]);
                }
            }
        }

        return $sold;
    }

    /**
     * @param  array<string, array<string, int>>  $days
     * @param  array<string, array<int, true>>  $sold
     */
    private function addAvailability(Property $property, array &$days, array $sold): void
    {
        $rooms = Room::query()->where('property_id', $property->id)->get(['id', 'created_at']);
        $repairs = RoomRepairPeriod::query()->where('property_id', $property->id)->get()->groupBy('room_id');

        foreach (array_keys($days) as $date) {
            foreach ($rooms as $room) {
                $isSold = isset($sold[$date][$room->id]);
                $exists = ($room->created_at?->toDateString() ?? $date) <= $date;
                $repair = $repairs->get($room->id)?->contains(fn (RoomRepairPeriod $p) => $p->covers($date)) ?? false;

                if ($isSold || ($exists && ! $repair)) {
                    $days[$date]['available']++;
                }
                if ($isSold) {
                    $days[$date]['sold']++;
                }
            }
        }
    }

    /**
     * @param  array<string, int>  $values
     * @return array<string, int|float>
     */
    private function withRatios(array $values): array
    {
        $available = $values['available'];
        $sold = $values['sold'];

        return [
            ...$values,
            'occupancy' => $available > 0 ? round($sold * 100 / $available, 1) : 0.0,
            'adr' => $sold > 0 ? (int) round($values['room_net'] / $sold) : 0,
            'revpar' => $available > 0 ? (int) round($values['room_net'] / $available) : 0,
        ];
    }

    /**
     * Semua yang di-void pada periode ini.
     *
     * @param  list<int>  $ids
     * @param  Collection<int, string>  $names
     * @return list<array<string, mixed>>
     */
    private function voids(array $ids, Collection $names, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from->startOfDay(), $to->endOfDay()];
        $rows = [];

        $sources = [
            'Folio' => [FolioItem::query(), fn (FolioItem $i) => $i->type->label().': '.$i->description],
            'Pembayaran' => [Payment::query(), fn (Payment $p) => $p->receiptNumber().' ('.$p->method->label().')'],
            'Pengeluaran' => [CashExpense::query(), fn (CashExpense $e) => $e->description],
            'Setoran' => [CashDeposit::query(), fn (CashDeposit $d) => $d->recipient],
        ];

        foreach ($sources as $kind => [$query, $describe]) {
            $records = $query->whereIn('property_id', $ids)->whereBetween('voided_at', $range)->with('voidedBy:id,name')->get();

            foreach ($records as $record) {
                $rows[] = [
                    'at' => $record->voided_at->format('Y-m-d H:i'),
                    'property' => $names[$record->property_id],
                    'kind' => $kind,
                    'description' => $describe($record),
                    'amount' => $record->amount,
                    'reason' => $record->void_reason,
                    'by' => $record->voidedBy?->name,
                ];
            }
        }

        usort($rows, fn (array $a, array $b) => strcmp($a['at'], $b['at']));

        return $rows;
    }

    /**
     * Piutang yang masih terbuka saat ini dari check-out sampai akhir periode.
     *
     * @param  list<int>  $ids
     * @param  Collection<int, string>  $names
     * @return list<array<string, mixed>>
     */
    private function receivables(array $ids, Collection $names, CarbonImmutable $to): array
    {
        $rows = [];

        $reservations = Reservation::query()
            ->whereIn('property_id', $ids)
            ->where('receivable_amount', '>', 0)
            ->where('checked_out_at', '<=', $to->endOfDay())
            ->with('guest:id,name,phone')
            ->orderBy('checked_out_at')
            ->get();

        foreach ($reservations as $reservation) {
            $balance = $this->folio->summary($reservation)['balance'];

            if ($balance > 0) {
                $rows[] = [
                    'reservation_id' => $reservation->id,
                    'property' => $names[$reservation->property_id],
                    'guest' => $reservation->guest->name,
                    'phone' => $reservation->guest->phone,
                    'checked_out' => $reservation->checked_out_at?->toDateString(),
                    'amount' => $balance,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  list<int>  $ids
     * @param  Collection<int, string>  $names
     * @return list<array<string, mixed>>
     */
    private function shiftDifferences(array $ids, Collection $names, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return array_values(Shift::query()
            ->whereIn('property_id', $ids)
            ->whereBetween('closed_at', [$from->startOfDay(), $to->endOfDay()])
            ->where('difference', '!=', 0)
            ->with('closer:id,name')
            ->orderBy('closed_at')
            ->get()
            ->map(fn (Shift $s) => [
                'shift_id' => $s->id,
                'property' => $names[$s->property_id],
                'closed_at' => $s->closed_at?->format('Y-m-d H:i'),
                'by' => $s->closer?->name,
                'difference' => $s->difference,
                'note' => $s->note,
            ])
            ->all());
    }
}
