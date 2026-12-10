<?php

namespace App\Http\Controllers;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    /** Hari ini (daftar per kamar), minggu Senin–Minggu, atau satu bulan kalender. */
    public const VIEWS = ['hari', 'minggu', 'bulan'];

    public function __invoke(Request $request): Response
    {
        $property = CurrentProperty::get($request);
        $today = CarbonImmutable::today();

        $view = $request->query('view');
        $view = in_array($view, self::VIEWS, true) ? $view : 'bulan';
        $date = $this->date((string) $request->query('date')) ?? $today;

        [$start, $days] = match ($view) {
            'hari' => [$date, 1],
            'minggu' => [$date->startOfWeek(CarbonInterface::MONDAY), 7],
            default => [$date->startOfMonth(), $date->daysInMonth],
        };
        $end = $start->addDays($days);

        $period = [
            'view' => $view,
            'start' => $start->toDateString(),
            'days' => $days,
            'today' => $today->toDateString(),
            'sources' => ReservationSource::options(),
        ];

        if (! $property) {
            return Inertia::render('calendar/index', [...$period, 'rooms' => [], 'stays' => []]);
        }

        // Tiga query saja: kamar, tipe (eager), dan blok reservasi pada rentang tampil.
        $rooms = Room::query()
            ->where('property_id', $property->id)
            ->with('roomType:id,name,base_rate')
            ->orderBy('floor')
            ->orderByRaw('LENGTH(number)')
            ->orderBy('number')
            ->get();

        $stays = ReservationRoom::query()
            ->where('property_id', $property->id)
            ->where('is_active', true)
            ->where('check_in', '<', $end->toDateString())
            ->where(function (Builder $query) use ($view, $start, $today) {
                // Tampilan harian juga memuat tamu yang pulang pada tanggal itu.
                $query->where('check_out', $view === 'hari' ? '>=' : '>', $start->toDateString());

                // Tamu yang lewat jadwal tetapi belum check-out tetap terlihat di daftar hari ini.
                if ($view === 'hari' && $start->equalTo($today)) {
                    $query->orWhereHas('reservation', fn (Builder $r) => $r->where('status', ReservationStatus::Menginap));
                }
            })
            ->with(['reservation:id,guest_id,status,source', 'reservation.guest:id,name'])
            ->get();

        return Inertia::render('calendar/index', [
            ...$period,
            'rooms' => $rooms->map(fn (Room $r) => [
                'id' => $r->id,
                'number' => $r->number,
                'floor' => $r->floor,
                'status' => $r->status->value,
                'type' => $r->roomType->name,
                'rate' => $r->roomType->base_rate,
            ])->values(),
            'stays' => $stays->map(fn (ReservationRoom $s) => [
                'id' => $s->id,
                'reservation_id' => $s->reservation_id,
                'room_id' => $s->room_id,
                'check_in' => $s->check_in->toDateString(),
                'check_out' => $s->check_out->toDateString(),
                'status' => $s->reservation->status->value,
                'guest' => $s->reservation->guest->name,
                'source' => $s->reservation->source->value,
            ])->values(),
        ]);
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::parse($value)->startOfDay();
    }
}
