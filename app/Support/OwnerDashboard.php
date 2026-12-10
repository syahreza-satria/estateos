<?php

namespace App\Support;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\Property;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\Shift;
use App\Services\ReportService;
use App\Services\ShiftService;
use Carbon\CarbonImmutable;

/** Ringkasan hari ini untuk owner, semua properti aktif. */
class OwnerDashboard
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ShiftService $shifts,
    ) {}

    /** @return array<string, mixed> */
    public function today(): array
    {
        $today = CarbonImmutable::today();
        $properties = Property::query()->where('is_active', true)->orderBy('name')->get();
        $report = $this->reports->report($properties, $today, $today);

        $rows = array_map(function (array $row) use ($today): array {
            $id = (int) $row['property_id'];
            $rooms = Room::query()->where('property_id', $id)->get(['id', 'status']);
            $occupied = $rooms->where('status', RoomStatus::Terisi)->count();
            $repair = $rooms->where('status', RoomStatus::Perbaikan)->count();
            $drawer = $this->drawer($id);
            $unconfirmed = (int) CashDeposit::query()
                ->where('property_id', $id)->whereNull('voided_at')->whereNull('received_at')->sum('amount');

            return [
                'id' => $id,
                'name' => $row['name'],
                'occupancy' => $row['occupancy'],
                'sold' => $row['sold'],
                'available' => $row['available'],
                'occupied' => $occupied,
                'empty' => $rooms->count() - $occupied - $repair,
                'repair' => $repair,
                'check_ins' => $this->arrivals($id, $today),
                'check_outs' => $this->departures($id, $today),
                'revenue' => $row['revenue'],
                'received' => $row['received'],
                'drawer' => $drawer['amount'],
                'shift_open' => $drawer['open'],
                'unconfirmed' => $unconfirmed,
                'undeposited' => $drawer['amount'] + $unconfirmed,
            ];
        }, $report['properties']);

        $total = [
            'occupancy' => $report['total']['occupancy'],
            'sold' => $report['total']['sold'],
            'available' => $report['total']['available'],
            'revenue' => $report['total']['revenue'],
            'received' => $report['total']['received'],
        ];
        foreach (['occupied', 'empty', 'repair', 'drawer', 'unconfirmed', 'undeposited'] as $key) {
            $total[$key] = array_sum(array_column($rows, $key));
        }
        foreach (['check_ins', 'check_outs'] as $key) {
            $total[$key] = [
                'done' => array_sum(array_column(array_column($rows, $key), 'done')),
                'total' => array_sum(array_column(array_column($rows, $key), 'total')),
            ];
        }

        return [
            'date' => $today->toDateString(),
            'total' => $total,
            'properties' => $rows,
            'pending' => [
                'reservations' => count(ApprovalQueue::forOwner()),
                'cash' => CashDeposit::query()->whereNull('voided_at')
                    ->where(fn ($q) => $q->whereNull('received_at')->orWhereNotNull('void_requested_at'))->count()
                    + CashExpense::query()->whereNull('voided_at')->whereNotNull('void_requested_at')->count(),
            ],
        ];
    }

    /** Uang di laci: kas seharusnya shift terbuka, atau hitungan penutupan terakhir.
     *
     * @return array{amount: int, open: bool}
     */
    private function drawer(int $propertyId): array
    {
        $open = $this->shifts->current($propertyId);

        if ($open) {
            return ['amount' => $this->shifts->summary($open)['expected'], 'open' => true];
        }

        $last = Shift::query()->where('property_id', $propertyId)->whereNotNull('closed_at')->latest('id')->first();

        return ['amount' => (int) $last?->counted_cash, 'open' => false];
    }

    /** @return array{done: int, total: int} */
    private function arrivals(int $propertyId, CarbonImmutable $today): array
    {
        $stays = ReservationRoom::query()
            ->where('property_id', $propertyId)
            ->where('is_active', true)
            ->where('check_in', $today->toDateString())
            ->with('reservation:id,status')
            ->get();

        return [
            'done' => $stays->filter(fn (ReservationRoom $s) => in_array($s->reservation->status, [ReservationStatus::Menginap, ReservationStatus::CheckOut], true))->count(),
            'total' => $stays->count(),
        ];
    }

    /** Rencana check-out hari ini, termasuk yang sudah selesai (check-out lebih awal ikut terhitung).
     *
     * @return array{done: int, total: int}
     */
    private function departures(int $propertyId, CarbonImmutable $today): array
    {
        $stays = ReservationRoom::query()
            ->where('property_id', $propertyId)
            ->where('is_active', true)
            ->where('check_out', $today->toDateString())
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', [ReservationStatus::Menginap->value, ReservationStatus::CheckOut->value]))
            ->with('reservation:id,status')
            ->get();

        return [
            'done' => $stays->filter(fn (ReservationRoom $s) => $s->reservation->status === ReservationStatus::CheckOut)->count(),
            'total' => $stays->count(),
        ];
    }
}
