<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomTypeRequest;
use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoomTypeController extends Controller
{
    public function create(Property $property): Response
    {
        Gate::authorize('create', RoomType::class);

        return Inertia::render('room-types/form', [
            'property' => $property->only(['id', 'name']),
            'roomType' => null,
        ]);
    }

    public function store(RoomTypeRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('create', RoomType::class);

        $property->roomTypes()->create($request->validated());

        return to_route('properties.show', $property)->with('success', 'Tipe kamar berhasil ditambahkan.');
    }

    public function edit(RoomType $roomType): Response
    {
        Gate::authorize('update', $roomType);

        return Inertia::render('room-types/form', [
            'property' => $roomType->property->only(['id', 'name']),
            'roomType' => $roomType->only(['id', 'name', 'capacity', 'base_rate']),
        ]);
    }

    public function update(RoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        Gate::authorize('update', $roomType);

        $roomType->update($request->validated());

        return to_route('properties.show', $roomType->property_id)->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        Gate::authorize('delete', $roomType);

        if ($roomType->rooms()->exists()) {
            return back()->with('error', 'Tipe kamar masih dipakai oleh kamar dan tidak dapat dihapus.');
        }

        $roomType->delete();

        return back()->with('success', 'Tipe kamar dihapus.');
    }
}
