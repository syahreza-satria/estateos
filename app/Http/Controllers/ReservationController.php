<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Exceptions\RoomUnavailableException;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Services\BookingService;
use App\Services\FolioService;
use App\Services\ShiftService;
use App\Support\ApprovalQueue;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Reservation::class);

        $property = CurrentProperty::get($request);
        $q = trim((string) $request->query('q', ''));
        $status = ReservationStatus::tryFrom((string) $request->query('status', ''));

        $query = Reservation::query()
            ->where('property_id', $property?->id)
            ->with(['guest:id,name,phone', 'roomStays.room:id,number'])
            ->latest('id');

        if ($status) {
            $query->where('status', $status->value);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '\\%_').'%';
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($like, $q, $digits) {
                $w->where('ota_ref', 'like', $like)
                    ->orWhereHas('guest', function ($g) use ($like, $digits) {
                        $g->where('name', 'like', $like);
                        if ($digits !== null && $digits !== '') {
                            $g->orWhere('phone', 'like', '%'.$digits.'%');
                        }
                    });
                if (ctype_digit($q)) {
                    $w->orWhere('id', (int) $q);
                }
            });
        }

        $page = $query->paginate(20)->withQueryString();

        return Inertia::render('reservations/index', [
            'approvals' => $request->user()->isOwner() ? ApprovalQueue::forOwner() : [],
            'filters' => ['q' => $q, 'status' => $status?->value],
            'statuses' => array_map(fn (ReservationStatus $s) => ['value' => $s->value, 'label' => $s->label()], ReservationStatus::cases()),
            'reservations' => $page->through(fn (Reservation $r) => [
                'id' => $r->id,
                'guest' => $r->guest->name,
                'phone' => $r->guest->phone,
                'status' => $r->status->value,
                'source' => $r->source->label(),
                'ota_ref' => $r->ota_ref,
                'rooms' => $r->roomStays->map(fn (ReservationRoom $s) => [
                    'number' => $s->room->number,
                    'check_in' => $s->check_in->toDateString(),
                    'check_out' => $s->check_out->toDateString(),
                ])->values(),
            ]),
        ]);
    }

    public function store(StoreReservationRequest $request, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        $property = CurrentProperty::get($request);
        abort_if($property === null, 403);

        try {
            $reservation = $bookings->create(
                $property,
                ['name' => $request->string('guest_name')->toString(), 'phone' => $request->input('guest_phone')],
                [['room_id' => (int) $request->input('room_id'), 'check_in' => $request->checkIn(), 'check_out' => $request->checkOut()]],
                [
                    'source' => ReservationSource::from($request->string('source')->toString()),
                    'ota_ref' => $request->input('ota_ref'),
                    'adults' => (int) $request->input('adults'),
                    'notes' => $request->input('notes'),
                ],
                $request->user(),
            );
        } catch (RoomUnavailableException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()])->withInput();
        }

        // Booking dari kalender kembali ke tampilan yang sedang dipakai.
        parse_str((string) parse_url(url()->previous(), PHP_URL_QUERY), $previous);

        return to_route('calendar', array_filter([
            'view' => in_array($previous['view'] ?? null, ['hari', 'minggu'], true) ? $previous['view'] : null,
            'date' => $request->checkIn()->toDateString(),
        ]))->with('success', "Reservasi #{$reservation->id} berhasil dibuat.");
    }

    public function show(Request $request, Reservation $reservation, FolioService $folio): Response
    {
        Gate::authorize('view', $reservation);
        $summary = $folio->summary($reservation);
        $isOwner = $request->user()->isOwner();

        $reservation->load(['guest', 'roomStays.room.roomType', 'creator:id,name']);
        $reschedulable = $reservation->status->isReschedulable();

        return Inertia::render('reservations/show', [
            'reservation' => [
                'id' => $reservation->id,
                'status' => $reservation->status->value,
                'status_label' => $reservation->status->label(),
                'source' => $reservation->source->value,
                'ota_ref' => $reservation->ota_ref,
                'adults' => $reservation->adults,
                'notes' => $reservation->notes,
                'created_by' => $reservation->creator?->name,
                'created_at' => $reservation->created_at?->toDateTimeString(),
                'guest' => [
                    'name' => $reservation->guest->name,
                    'phone' => $reservation->guest->phone,
                    'id_type' => $reservation->guest->id_type,
                    // Nomor lengkap hanya untuk owner; lainnya cukup 4 digit terakhir.
                    'id_number' => $this->identity($reservation->guest->id_number, $isOwner),
                ],
            ],
            'stays' => $reservation->roomStays->map(fn (ReservationRoom $s) => [
                'id' => $s->id,
                'room_id' => $s->room_id,
                'room' => $s->room->number,
                'type' => $s->room->roomType->name,
                'check_in' => $s->check_in->toDateString(),
                'check_out' => $s->check_out->toDateString(),
                'nights' => $s->nightsCount(),
                'rate' => $s->rate,
                'total' => $s->rate * $s->nightsCount(),
                'is_active' => $s->is_active,
            ])->values(),
            // Terkonfirmasi otomatis lewat pembayaran pertama; check-in/out punya tombol sendiri.
            'actions' => collect([ReservationStatus::Batal, ReservationStatus::NoShow])
                ->filter(fn (ReservationStatus $s) => $reservation->status->canTransitionTo($s))
                ->map(fn (ReservationStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
            'canCheckIn' => $reservation->status === ReservationStatus::Terkonfirmasi,
            'canCheckOut' => $reservation->status === ReservationStatus::Menginap,
            'isOwner' => $isOwner,
            'idTypes' => GuestIdentityController::TYPES,
            'canExtend' => $reservation->status === ReservationStatus::Menginap,
            'today' => CarbonImmutable::today()->toDateString(),
            'hasOpenShift' => app(ShiftService::class)->current($reservation->property_id) !== null,
            'checkout' => [
                'requested_at' => $reservation->checkout_requested_at?->toDateTimeString(),
                'receivable_amount' => $reservation->receivable_amount,
                'checked_in_at' => $reservation->checked_in_at?->toDateTimeString(),
                'checked_out_at' => $reservation->checked_out_at?->toDateTimeString(),
            ],
            'folio' => [
                'editable' => in_array($reservation->status, [ReservationStatus::Tentatif, ReservationStatus::Terkonfirmasi, ReservationStatus::Menginap], true),
                'can_add_charge' => $reservation->status === ReservationStatus::Menginap,
                'room_lines' => $summary['room_lines'],
                'items' => $summary['items']->map(fn (FolioItem $i) => [
                    'id' => $i->id,
                    'type' => $i->type->value,
                    'description' => $i->description,
                    'amount' => $i->amount,
                    'by' => $i->creator?->name,
                    'pending_approval' => $i->isPendingApproval(),
                    'voided' => $i->isVoided(),
                    'void_reason' => $i->void_reason,
                    'void_requested' => $i->hasVoidRequest(),
                ])->values(),
                ...collect($summary)->only(['room_total', 'extra_total', 'discount_total', 'pending_discount_total', 'subtotal', 'service', 'tax', 'tax_included', 'total', 'paid', 'balance', 'discount_free'])->all(),
            ],
            'payments' => $reservation->payments()->with('receiver:id,name')->orderBy('id')->get()->map(fn (Payment $p) => [
                'id' => $p->id,
                'receipt_number' => $p->receiptNumber(),
                'method' => $p->method->label(),
                'bank' => $p->bank,
                'amount' => $p->amount,
                'at' => $p->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                'by' => $p->receiver?->name,
                'has_proof' => $p->proof_path !== null,
                'voided' => $p->isVoided(),
                'void_reason' => $p->void_reason,
                'void_requested' => $p->hasVoidRequest(),
            ])->values(),
            'methods' => collect(PaymentMethod::cases())
                ->reject(fn (PaymentMethod $m) => $m === PaymentMethod::OtaPrepaid && ! $reservation->source->isOta())
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])->values(),
            'canReschedule' => $reschedulable,
            'rooms' => $reschedulable
                ? Room::query()->where('property_id', $reservation->property_id)->with('roomType:id,name')
                    ->orderBy('floor')->orderByRaw('LENGTH(number)')->orderBy('number')->get()
                    ->map(fn (Room $r) => ['id' => $r->id, 'number' => $r->number, 'type' => $r->roomType->name])
                : [],
            'sources' => array_map(fn (ReservationSource $s) => ['value' => $s->value, 'label' => $s->label(), 'ota' => $s->isOta()], ReservationSource::cases()),
        ]);
    }

    private function identity(?string $number, bool $full): ?string
    {
        if ($number === null || $full) {
            return $number;
        }

        return '•••• '.mb_substr($number, -4);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $source = ReservationSource::from($request->string('source')->toString());
        $reservation->update([
            'source' => $source,
            'ota_ref' => $source->isOta() ? $request->input('ota_ref') : null,
            'adults' => (int) $request->input('adults'),
            'notes' => $request->input('notes'),
        ]);

        return back()->with('success', 'Reservasi diperbarui.');
    }
}
