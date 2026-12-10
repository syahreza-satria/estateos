<?php

namespace App\Http\Controllers;

use App\Enums\ReservationSource;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public const DAYS = 31;

    /** @return list<array{value: string, label: string, ota: bool}> */
    private function sources(): array
    {
        return array_map(fn (ReservationSource $s) => ['value' => $s->value, 'label' => $s->label(), 'ota' => $s->isOta()], ReservationSource::cases());
    }

    public function __invoke(Request $request): Response
    {
        $property = CurrentProperty::get($request);

        $start = CarbonImmutable::today();
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('start'))) {
            $start = CarbonImmutable::parse((string) $request->query('start'))->startOfDay();
        }
        $end = $start->addDays(self::DAYS);

        if (! $property) {
            return Inertia::render('calendar/index', [
                'start' => $start->toDateString(),
                'days' => self::DAYS,
                'today' => CarbonImmutable::today()->toDateString(),
                'rooms' => [],
                'stays' => [],
                'sources' => $this->sources(),
            ]);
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
            ->where('check_out', '>', $start->toDateString())
            ->with(['reservation:id,guest_id,status,source', 'reservation.guest:id,name'])
            ->get();

        return Inertia::render('calendar/index', [
            'start' => $start->toDateString(),
            'days' => self::DAYS,
            'today' => CarbonImmutable::today()->toDateString(),
            'sources' => $this->sources(),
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
}
