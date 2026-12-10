<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Http\Requests\PropertyRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Property::class);

        return Inertia::render('properties/index', [
            'properties' => Property::query()
                ->withCount(['rooms', 'roomTypes'])
                ->orderBy('name')
                ->get()
                ->map(fn (Property $p) => [
                    ...$this->payload($p),
                    'rooms_count' => $p->rooms_count,
                    'room_types_count' => $p->room_types_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Property::class);

        return Inertia::render('properties/form', [
            'property' => null,
            'types' => $this->types(),
        ]);
    }

    public function store(PropertyRequest $request): RedirectResponse
    {
        Gate::authorize('create', Property::class);

        $property = Property::create($request->validated());

        return to_route('properties.show', $property)->with('success', 'Properti berhasil ditambahkan.');
    }

    public function show(Property $property): Response
    {
        Gate::authorize('view', $property);

        return Inertia::render('properties/show', [
            'property' => $this->payload($property),
            'roomTypes' => $property->roomTypes()->withCount('rooms')->orderBy('name')->get(),
            'rooms' => $property->rooms()->with('roomType:id,name')->orderBy('number')->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'number' => $r->number,
                    'floor' => $r->floor,
                    'status' => $r->status->value,
                    'room_type' => $r->roomType->name,
                ]),
        ]);
    }

    public function edit(Property $property): Response
    {
        Gate::authorize('update', $property);

        return Inertia::render('properties/form', [
            'property' => $this->payload($property),
            'types' => $this->types(),
        ]);
    }

    public function update(PropertyRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $property->update($request->validated());

        return to_route('properties.show', $property)->with('success', 'Properti berhasil diperbarui.');
    }

    /** @return array<string, mixed> */
    private function payload(Property $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'type' => $p->type->value,
            'address' => $p->address,
            'checkin_time' => substr((string) $p->checkin_time, 0, 5),
            'checkout_time' => substr((string) $p->checkout_time, 0, 5),
            'tax_percent' => (float) $p->tax_percent,
            'service_percent' => (float) $p->service_percent,
            'price_includes_tax' => $p->price_includes_tax,
            'discount_limit_percent' => (float) $p->discount_limit_percent,
            'is_active' => $p->is_active,
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private function types(): array
    {
        return array_map(
            fn (PropertyType $t) => ['value' => $t->value, 'label' => $t->label()],
            PropertyType::cases(),
        );
    }
}
