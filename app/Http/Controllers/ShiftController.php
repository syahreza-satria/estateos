<?php

namespace App\Http\Controllers;

use App\Enums\DepositMethod;
use App\Exceptions\FolioException;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\Payment;
use App\Models\Shift;
use App\Services\ShiftService;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ShiftController extends Controller
{
    public function index(Request $request, ShiftService $shifts): Response
    {
        $property = CurrentProperty::get($request);
        $current = $property ? $shifts->current($property->id) : null;
        $isOwner = $request->user()->isOwner();

        $history = Shift::query()
            ->where('property_id', $property?->id)
            ->whereNotNull('closed_at')
            ->with('user:id,name')
            ->latest('id')
            ->limit(20)
            ->get();

        return Inertia::render('shifts/index', [
            'current' => $current ? $this->detail($current, $shifts) : null,
            'suggestedOpening' => $history->first()?->counted_cash,
            'history' => $history->map(fn (Shift $s) => [
                'id' => $s->id,
                'opened_at' => $this->time($s->opened_at),
                'closed_at' => $this->time($s->closed_at),
                'user' => $s->user->name,
                'counted_cash' => $s->counted_cash,
                'difference' => $s->difference,
            ])->values(),
            'pending' => $isOwner ? $this->pending() : [],
            'isOwner' => $isOwner,
            'depositMethods' => $this->depositMethods(),
        ]);
    }

    public function show(Request $request, Shift $shift, ShiftService $shifts): Response
    {
        Gate::authorize('view', $shift);

        return Inertia::render('shifts/show', [
            'shift' => $this->detail($shift, $shifts),
            'isOwner' => $request->user()->isOwner(),
            'depositMethods' => $this->depositMethods(),
        ]);
    }

    public function store(Request $request, ShiftService $shifts): RedirectResponse
    {
        $property = CurrentProperty::get($request);
        abort_if($property === null, 403);

        $data = $request->validate(
            ['opening_cash' => ['required', 'integer', 'min:0', 'max:2000000000']],
            [],
            ['opening_cash' => 'modal awal'],
        );

        try {
            $shifts->open($property->id, $request->user(), (int) $data['opening_cash']);
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Shift dibuka.');
    }

    public function close(Request $request, Shift $shift, ShiftService $shifts): RedirectResponse
    {
        Gate::authorize('operate', $shift);

        $data = $request->validate([
            'counted_cash' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['counted_cash' => 'kas dihitung', 'note' => 'catatan']);

        try {
            $shifts->close($shift, $request->user(), (int) $data['counted_cash'], $data['note'] ?? null);
        } catch (FolioException $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return to_route('shifts.show', $shift)->with('success', 'Shift ditutup.');
    }

    /** @return array<string, mixed> */
    private function detail(Shift $shift, ShiftService $shifts): array
    {
        $shift->loadMissing(['user:id,name', 'closer:id,name', 'property:id,name']);

        return [
            'id' => $shift->id,
            'property' => $shift->property->name,
            'is_open' => $shift->isOpen(),
            'opened_at' => $this->time($shift->opened_at),
            'opened_by' => $shift->user->name,
            'closed_at' => $this->time($shift->closed_at),
            'closed_by' => $shift->closer?->name,
            'counted_cash' => $shift->counted_cash,
            'difference' => $shift->difference,
            'note' => $shift->note,
            'summary' => $shifts->summary($shift),
            'payments' => Payment::query()
                ->where(fn ($q) => $q->where('shift_id', $shift->id)->orWhere('void_shift_id', $shift->id))
                ->with('reservation.guest:id,name')
                ->orderBy('id')
                ->get()
                ->map(fn (Payment $p) => [
                    'id' => $p->id,
                    'reservation_id' => $p->reservation_id,
                    'receipt_number' => $p->receiptNumber(),
                    'guest' => $p->reservation->guest->name,
                    'method' => $p->method->label(),
                    'amount' => $p->amount,
                    'received_here' => $p->shift_id === $shift->id,
                    'returned_here' => $p->void_shift_id === $shift->id,
                    'voided' => $p->isVoided(),
                    'void_reason' => $p->void_reason,
                ])->values(),
            'expenses' => CashExpense::query()
                ->where(fn ($q) => $q->where('shift_id', $shift->id)->orWhere('void_shift_id', $shift->id))
                ->with('creator:id,name')
                ->orderBy('id')
                ->get()
                ->map(fn (CashExpense $e) => $this->entry($e, $shift, ['description' => $e->description]))->values(),
            'deposits' => CashDeposit::query()
                ->where(fn ($q) => $q->where('shift_id', $shift->id)->orWhere('void_shift_id', $shift->id))
                ->with(['creator:id,name', 'receiver:id,name'])
                ->orderBy('id')
                ->get()
                ->map(fn (CashDeposit $d) => $this->entry($d, $shift, [
                    'description' => "{$d->method->label()} ke {$d->recipient}",
                    'received_by' => $d->received_at ? $d->receiver?->name : null,
                ]))->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function entry(CashExpense|CashDeposit $entry, Shift $shift, array $extra): array
    {
        return [
            'id' => $entry->id,
            'amount' => $entry->amount,
            'by' => $entry->creator?->name,
            'received_here' => $entry->shift_id === $shift->id,
            'returned_here' => $entry->void_shift_id === $shift->id,
            'voided' => $entry->isVoided(),
            'void_reason' => $entry->void_reason,
            'void_requested' => $entry->hasVoidRequest(),
            ...$extra,
        ];
    }

    /**
     * Setoran belum diterima dan pengajuan void kas, dari semua properti (untuk owner).
     *
     * @return list<array<string, mixed>>
     */
    private function pending(): array
    {
        $rows = [];

        $deposits = CashDeposit::query()
            ->whereNull('voided_at')
            ->where(fn ($q) => $q->whereNull('received_at')->orWhereNotNull('void_requested_at'))
            ->with('property:id,name')
            ->orderBy('id')
            ->get();

        foreach ($deposits as $d) {
            $rows[] = [
                'shift_id' => $d->shift_id,
                'property' => $d->property->name,
                'label' => ($d->hasVoidRequest() ? 'Pengajuan void setoran' : 'Setoran belum diterima')." · {$d->recipient}",
                'amount' => $d->amount,
            ];
        }

        $expenses = CashExpense::query()
            ->whereNull('voided_at')
            ->whereNotNull('void_requested_at')
            ->with('property:id,name')
            ->orderBy('id')
            ->get();

        foreach ($expenses as $e) {
            $rows[] = [
                'shift_id' => $e->shift_id,
                'property' => $e->property->name,
                'label' => "Pengajuan void pengeluaran · {$e->description}",
                'amount' => $e->amount,
            ];
        }

        return $rows;
    }

    /** @return list<array{value: string, label: string}> */
    private function depositMethods(): array
    {
        return array_map(fn (DepositMethod $m) => ['value' => $m->value, 'label' => $m->label()], DepositMethod::cases());
    }

    private function time(?CarbonImmutable $at): ?string
    {
        return $at?->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }
}
