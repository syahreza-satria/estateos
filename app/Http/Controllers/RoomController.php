<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Http\Requests\RoomRequest;
use App\Models\Property;
use App\Models\ReservationRoom;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function create(Property $property): Response
    {
        Gate::authorize('create', Room::class);

        return Inertia::render('rooms/form', [
            'property' => $property->only(['id', 'name']),
            'room' => null,
            'roomTypes' => $property->roomTypes()->orderBy('name')->get(['id', 'name']),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(RoomRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('create', Room::class);

        $property->rooms()->create($request->validated());

        return to_route('properties.show', $property)->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function edit(Room $room): Response
    {
        Gate::authorize('update', $room);

        return Inertia::render('rooms/form', [
            'property' => $room->property->only(['id', 'name']),
            'room' => [
                'id' => $room->id,
                'room_type_id' => $room->room_type_id,
                'number' => $room->number,
                'floor' => $room->floor,
                'status' => $room->status->value,
            ],
            'roomTypes' => $room->property->roomTypes()->orderBy('name')->get(['id', 'name']),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        $room->update($request->validated());

        return to_route('properties.show', $room->property_id)->with('success', 'Kamar berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);

        if (ReservationRoom::withoutGlobalScopes()->where('room_id', $room->id)->exists()) {
            return back()->with('error', 'Kamar punya riwayat reservasi dan tidak dapat dihapus. Ubah statusnya menjadi perbaikan jika tidak dipakai.');
        }

        $room->delete();

        return back()->with('success', 'Kamar dihapus.');
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(
            fn (RoomStatus $s) => ['value' => $s->value, 'label' => $s->label()],
            RoomStatus::cases(),
        );
    }
}
