<?php

namespace App\Http\Controllers;

use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\FolioItem;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Shift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/** Log audit, hanya baca dan hanya untuk owner. */
class AuditController extends Controller
{
    private const TYPES = [
        'reservasi' => ['label' => 'Reservasi', 'models' => [Reservation::class, ReservationRoom::class, Guest::class]],
        'kamar' => ['label' => 'Status kamar', 'models' => [Room::class]],
        'folio' => ['label' => 'Folio', 'models' => [FolioItem::class]],
        'pembayaran' => ['label' => 'Pembayaran', 'models' => [Payment::class]],
        'harga' => ['label' => 'Harga & pajak', 'models' => [RoomType::class, Property::class]],
        'kas' => ['label' => 'Shift & kas', 'models' => [Shift::class, CashExpense::class, CashDeposit::class]],
    ];

    private const NAMES = [
        Reservation::class => 'Reservasi',
        ReservationRoom::class => 'Kamar reservasi',
        Guest::class => 'Tamu',
        Room::class => 'Kamar',
        FolioItem::class => 'Baris folio',
        Payment::class => 'Pembayaran',
        RoomType::class => 'Tipe kamar',
        Property::class => 'Properti',
        Shift::class => 'Shift',
        CashExpense::class => 'Pengeluaran',
        CashDeposit::class => 'Setoran',
    ];

    private const EVENTS = ['created' => 'dibuat', 'updated' => 'diubah', 'deleted' => 'dihapus'];

    public function index(Request $request): Response
    {
        abort_unless((bool) $request->user()?->isOwner(), 403);

        $type = (string) $request->query('type', '');
        $property = (int) $request->query('property', '0');
        $properties = Property::query()->orderBy('name')->get(['id', 'name']);
        $names = $properties->pluck('name', 'id');

        $page = Activity::query()
            ->with('causer')
            ->when(isset(self::TYPES[$type]), fn ($q) => $q->whereIn('subject_type', self::TYPES[$type]['models']))
            ->when($property > 0, fn ($q) => $q->where('property_id', $property))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('audit/index', [
            'filters' => ['type' => isset(self::TYPES[$type]) ? $type : '', 'property' => $property ?: ''],
            'types' => collect(self::TYPES)->map(fn (array $t, string $key) => ['value' => $key, 'label' => $t['label']])->values(),
            'properties' => $properties,
            'activities' => $page->through(fn (Activity $a) => [
                'id' => $a->id,
                'at' => $a->created_at?->format('d/m/Y H:i'),
                'by' => $a->causer?->getAttribute('name') ?? 'Sistem',
                'property' => $names[$a->getAttribute('property_id')] ?? null,
                'subject' => (self::NAMES[$a->subject_type] ?? 'Data').($a->subject_id ? " #{$a->subject_id}" : ''),
                'action' => self::EVENTS[$a->description] ?? '· '.$a->description,
                'changes' => $this->changes($a),
            ]),
        ]);
    }

    /** @return list<array{field: string, old: string|null, new: string|null}> */
    private function changes(Activity $activity): array
    {
        $data = $activity->attribute_changes?->toArray() ?? [];
        $old = $data['old'] ?? [];
        $text = fn (mixed $v): ?string => $v === null ? null : (is_scalar($v) ? (string) $v : (string) json_encode($v));
        $rows = [];

        foreach ($data['attributes'] ?? [] as $field => $value) {
            // Pada data baru, kolom kosong tidak perlu ditampilkan.
            if ($value === null && ! array_key_exists($field, $old)) {
                continue;
            }
            $rows[] = ['field' => (string) $field, 'old' => $text($old[$field] ?? null), 'new' => $text($value)];
        }

        return $rows;
    }
}
