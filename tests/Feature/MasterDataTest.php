<?php

use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;

function propertyPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Guesthouse Baru',
        'type' => 'guesthouse',
        'address' => 'Jl. Contoh 1',
        'checkin_time' => '14:00',
        'checkout_time' => '12:00',
        'tax_percent' => 10,
        'service_percent' => 5,
        'price_includes_tax' => false,
        'is_active' => true,
    ], $overrides);
}

test('owner dapat menambah properti baru lewat data tanpa ubah kode', function () {
    $this->actingAs(owner());

    $this->post(route('properties.store'), propertyPayload())->assertRedirect();

    $p = Property::firstWhere('name', 'Guesthouse Baru');
    expect($p)->not->toBeNull()
        ->and((float) $p->tax_percent)->toBe(10.0)
        ->and((float) $p->service_percent)->toBe(5.0)
        ->and($p->price_includes_tax)->toBeFalse();
});

test('validasi properti', function () {
    $this->actingAs(owner());

    $this->post(route('properties.store'), propertyPayload(['name' => '', 'type' => 'villa', 'tax_percent' => 150, 'checkin_time' => '2pm']))
        ->assertSessionHasErrors(['name', 'type', 'tax_percent', 'checkin_time']);
});

test('owner dapat mengubah properti', function () {
    $p = Property::factory()->create();
    $this->actingAs(owner());

    $this->put(route('properties.update', $p), propertyPayload(['name' => 'Nama Baru', 'is_active' => false]))->assertRedirect();

    expect($p->fresh())->name->toBe('Nama Baru')->is_active->toBeFalse();
});

test('owner dapat membuat tipe kamar dan kamar', function () {
    $p = Property::factory()->create();
    $this->actingAs(owner());

    $this->post(route('properties.room-types.store', $p), ['name' => 'Deluxe', 'capacity' => 3, 'base_rate' => 650000])->assertRedirect();
    $type = RoomType::firstWhere('name', 'Deluxe');
    expect($type->base_rate)->toBe(650_000)->and($type->property_id)->toBe($p->id);

    $this->post(route('properties.rooms.store', $p), ['room_type_id' => $type->id, 'number' => '101', 'floor' => 1, 'status' => 'siap'])->assertRedirect();
    expect(Room::where('property_id', $p->id)->where('number', '101')->exists())->toBeTrue();
});

test('nomor kamar harus unik per properti tetapi boleh sama antar properti', function () {
    $a = Property::factory()->create();
    $b = Property::factory()->create();
    $typeA = RoomType::factory()->create(['property_id' => $a->id]);
    $typeB = RoomType::factory()->create(['property_id' => $b->id]);
    Room::factory()->create(['property_id' => $a->id, 'room_type_id' => $typeA->id, 'number' => '101']);
    $this->actingAs(owner());

    $this->post(route('properties.rooms.store', $a), ['room_type_id' => $typeA->id, 'number' => '101', 'status' => 'siap'])
        ->assertSessionHasErrors('number');
    $this->post(route('properties.rooms.store', $b), ['room_type_id' => $typeB->id, 'number' => '101', 'status' => 'siap'])
        ->assertSessionHasNoErrors();
});

test('kamar tidak dapat memakai tipe kamar milik properti lain', function () {
    $a = Property::factory()->create();
    $b = Property::factory()->create();
    $typeB = RoomType::factory()->create(['property_id' => $b->id]);
    $this->actingAs(owner());

    $this->post(route('properties.rooms.store', $a), ['room_type_id' => $typeB->id, 'number' => '201', 'status' => 'siap'])
        ->assertSessionHasErrors('room_type_id');
});

test('harga dasar harus bilangan bulat Rupiah', function () {
    $p = Property::factory()->create();
    $this->actingAs(owner());

    $this->post(route('properties.room-types.store', $p), ['name' => 'X', 'capacity' => 2, 'base_rate' => '250000.50'])
        ->assertSessionHasErrors('base_rate');
    $this->post(route('properties.room-types.store', $p), ['name' => 'X', 'capacity' => 2, 'base_rate' => -1])
        ->assertSessionHasErrors('base_rate');
});

test('tipe kamar yang masih dipakai kamar tidak dapat dihapus', function () {
    $p = Property::factory()->create();
    $type = RoomType::factory()->create(['property_id' => $p->id]);
    Room::factory()->create(['property_id' => $p->id, 'room_type_id' => $type->id]);
    $this->actingAs(owner());

    $this->delete(route('room-types.destroy', $type))->assertSessionHas('error');

    expect(RoomType::find($type->id))->not->toBeNull();
});

test('kamar dan tipe kosong dapat dihapus', function () {
    $p = Property::factory()->create();
    $type = RoomType::factory()->create(['property_id' => $p->id]);
    $room = Room::factory()->create(['property_id' => $p->id, 'room_type_id' => $type->id]);
    $this->actingAs(owner());

    $this->delete(route('rooms.destroy', $room))->assertSessionHas('success');
    $this->delete(route('room-types.destroy', $type))->assertSessionHas('success');

    expect(Room::count())->toBe(0)->and(RoomType::count())->toBe(0);
});

test('seeder membuat 3 properti contoh dengan 30 sampai 50 kamar', function () {
    $this->seed();

    expect(Property::count())->toBe(3);
    Property::withCount('rooms')->get()->each(
        fn ($p) => expect($p->rooms_count)->toBeBetween(30, 50)
    );
});
