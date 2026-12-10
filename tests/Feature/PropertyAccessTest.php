<?php

use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;

beforeEach(function () {
    $this->a = Property::factory()->create(['name' => 'Properti A']);
    $this->b = Property::factory()->create(['name' => 'Properti B']);
    $this->c = Property::factory()->create(['name' => 'Properti C']);

    foreach ([$this->a, $this->b, $this->c] as $p) {
        $type = RoomType::factory()->create(['property_id' => $p->id]);
        Room::factory()->create(['property_id' => $p->id, 'room_type_id' => $type->id]);
    }
});

test('owner melihat semua properti, tipe kamar, dan kamar', function () {
    $this->actingAs(owner());

    expect(Property::count())->toBe(3)
        ->and(RoomType::count())->toBe(3)
        ->and(Room::count())->toBe(3);
});

test('resepsionis hanya melihat properti yang ditugaskan', function () {
    $this->actingAs(receptionist($this->a));

    expect(Property::pluck('name')->all())->toBe(['Properti A'])
        ->and(RoomType::pluck('property_id')->unique()->all())->toBe([$this->a->id])
        ->and(Room::pluck('property_id')->unique()->all())->toBe([$this->a->id]);
});

test('resepsionis dengan dua properti melihat keduanya, bukan yang ketiga', function () {
    $this->actingAs(receptionist($this->a, $this->b));

    expect(Property::pluck('id')->sort()->values()->all())->toBe([$this->a->id, $this->b->id])
        ->and(Room::where('property_id', $this->c->id)->exists())->toBeFalse();
});

test('resepsionis tanpa properti tidak melihat apa pun', function () {
    $this->actingAs(receptionist());

    expect(Property::count())->toBe(0)->and(Room::count())->toBe(0);
});

test('resepsionis tidak dapat membuka properti lain', function () {
    $this->actingAs(receptionist($this->a));

    $this->get(route('properties.show', $this->a))->assertOk();
    $this->get(route('properties.show', $this->b))->assertNotFound();
});

test('resepsionis tidak dapat membuka kamar atau tipe kamar properti lain', function () {
    $this->actingAs(receptionist($this->a));
    $otherRoom = Room::withoutGlobalScopes()->where('property_id', $this->b->id)->first();
    $otherType = RoomType::withoutGlobalScopes()->where('property_id', $this->b->id)->first();

    $this->get(route('rooms.edit', $otherRoom->id))->assertNotFound();
    $this->get(route('room-types.edit', $otherType->id))->assertNotFound();
});

test('resepsionis tidak dapat mengelola master data meski di propertinya sendiri', function () {
    $user = receptionist($this->a);
    $room = Room::where('property_id', $this->a->id)->first();
    $type = RoomType::where('property_id', $this->a->id)->first();
    $this->actingAs($user);

    $this->get(route('properties.create'))->assertForbidden();
    $this->post(route('properties.store'), [])->assertForbidden();
    $this->put(route('properties.update', $this->a), [])->assertForbidden();
    $this->get(route('rooms.edit', $room))->assertForbidden();
    $this->put(route('rooms.update', $room), [])->assertForbidden();
    $this->delete(route('rooms.destroy', $room))->assertForbidden();
    $this->post(route('properties.room-types.store', $this->a), [])->assertForbidden();
    $this->put(route('room-types.update', $type), [])->assertForbidden();
    $this->delete(route('room-types.destroy', $type))->assertForbidden();
});

test('resepsionis tidak dapat mengubah harga dasar', function () {
    $type = RoomType::where('property_id', $this->a->id)->first();
    $this->actingAs(receptionist($this->a));

    $this->put(route('room-types.update', $type), ['name' => $type->name, 'capacity' => 2, 'base_rate' => 1])
        ->assertForbidden();

    expect($type->fresh()->base_rate)->toBe(300_000);
});

test('resepsionis tidak dapat membuka halaman user', function () {
    $this->actingAs(receptionist($this->a));

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
});

test('properti aktif hanya dapat dipilih dari properti yang boleh diakses', function () {
    $this->actingAs(receptionist($this->a));

    $this->put(route('current-property.update'), ['property_id' => $this->b->id])->assertNotFound();
    $this->put(route('current-property.update'), ['property_id' => $this->a->id])->assertRedirect();
    expect(session('current_property_id'))->toBe($this->a->id);
});

test('properti aktif default ke properti pertama yang boleh diakses', function () {
    $this->actingAs(receptionist($this->b));

    $this->get(route('calendar'))->assertInertia(fn ($page) => $page
        ->where('currentProperty.id', $this->b->id)
        ->has('properties', 1));
});

test('mengganti property_id di sesi ke properti lain tidak memberi akses', function () {
    $this->actingAs(receptionist($this->a))
        ->withSession(['current_property_id' => $this->b->id]);

    $this->get(route('calendar'))->assertInertia(fn ($page) => $page->where('currentProperty.id', $this->a->id));
});
