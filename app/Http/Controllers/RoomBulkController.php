<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Tambah banyak kamar sekaligus dari rentang nomor. Semua dibuat, atau tidak sama sekali. */
class RoomBulkController extends Controller
{
    public const MAX_ROOMS = 100;

    public function create(Property $property): Response
    {
        Gate::authorize('create', Room::class);

        return Inertia::render('rooms/bulk', [
            'property' => $property->only(['id', 'name']),
            'roomTypes' => $property->roomTypes()->orderBy('name')->get(['id', 'name']),
            'maxRooms' => self::MAX_ROOMS,
        ]);
    }

    public function store(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('create', Room::class);

        $data = $request->validate([
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')->where('property_id', $property->id)],
            'from' => ['required', 'integer', 'between:1,99999'],
            'to' => ['required', 'integer', 'between:1,99999', 'gte:from'],
            'floor' => ['nullable', 'integer', 'between:-5,100'],
        ], [], ['room_type_id' => 'tipe kamar', 'from' => 'nomor awal', 'to' => 'nomor akhir', 'floor' => 'lantai']);

        $from = (int) $data['from'];
        $to = (int) $data['to'];

        if ($to - $from >= self::MAX_ROOMS) {
            throw ValidationException::withMessages(['to' => 'Maksimal '.self::MAX_ROOMS.' kamar sekali tambah.']);
        }

        $numbers = array_map(strval(...), range($from, $to));
        $taken = $property->rooms()->whereIn('number', $numbers)->pluck('number')->sort(SORT_NATURAL);

        if ($taken->isNotEmpty()) {
            throw ValidationException::withMessages([
                'from' => 'Tidak ada kamar yang dibuat. Nomor ini sudah ada: '.$taken->implode(', ').'.',
            ]);
        }

        DB::transaction(function () use ($property, $numbers, $data): void {
            foreach ($numbers as $number) {
                $property->rooms()->create([
                    'room_type_id' => $data['room_type_id'],
                    'number' => $number,
                    'floor' => $data['floor'] ?? null,
                    'status' => RoomStatus::Siap,
                ]);
            }
        });

        return to_route('properties.show', $property)->with('success', count($numbers).' kamar berhasil ditambahkan.');
    }
}
