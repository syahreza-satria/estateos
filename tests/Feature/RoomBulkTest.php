<?php

use App\Models\Room;

beforeEach(function () {
    $this->property = propertyWithRooms(2); // 101, 102
    $this->type = $this->property->roomTypes()->firstOrFail();
    $this->url = "/properties/{$this->property->id}/rooms-bulk";
});

function addRooms(array $data)
{
    return test()->actingAs(owner())
        ->post(test()->url, ['room_type_id' => test()->type->id, 'floor' => 2, ...$data]);
}

function roomCount(): int
{
    return Room::withoutGlobalScopes()->where('property_id', test()->property->id)->count();
}

test('owner menambah kamar dari rentang nomor', function () {
    addRooms(['from' => 201, 'to' => 210])->assertSessionHasNoErrors();

    expect(roomCount())->toBe(12)
        ->and(roomNumber($this->property, '205'))->floor->toBe(2)->room_type_id->toBe($this->type->id);
});

test('bila ada nomor yang sudah dipakai, tidak ada kamar yang dibuat', function () {
    addRooms(['from' => 100, 'to' => 105])
        ->assertSessionHasErrors(['from' => 'Tidak ada kamar yang dibuat. Nomor ini sudah ada: 101, 102.']);

    expect(roomCount())->toBe(2);
});

test('rentang terbalik atau lebih dari 100 kamar ditolak', function () {
    addRooms(['from' => 210, 'to' => 201])->assertSessionHasErrors('to');
    addRooms(['from' => 201, 'to' => 301])->assertSessionHasErrors('to');

    expect(roomCount())->toBe(2);
});

test('tipe kamar properti lain ditolak', function () {
    $foreign = propertyWithRooms()->roomTypes()->firstOrFail();

    addRooms(['from' => 201, 'to' => 202, 'room_type_id' => $foreign->id])->assertSessionHasErrors('room_type_id');
});

test('resepsionis tidak boleh menambah kamar massal', function () {
    $this->actingAs(receptionist($this->property))
        ->post($this->url, ['room_type_id' => $this->type->id, 'from' => 201, 'to' => 202])
        ->assertForbidden();

    expect(roomCount())->toBe(2);
});
