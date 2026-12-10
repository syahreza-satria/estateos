<?php

use App\Models\Guest;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->resepsionis = receptionist($this->property);
    $this->reservation = book(roomNumber($this->property, '101'), inDays(0), inDays(2), 'Budi Santso', '081234567890');
    $this->url = "/reservations/{$this->reservation->id}/guest";
});

test('resepsionis memperbaiki nama dan HP tamu, tercatat di audit', function () {
    $this->actingAs($this->resepsionis)
        ->put($this->url, ['name' => ' Budi Santoso ', 'phone' => '0812-9999-0000'])
        ->assertSessionHasNoErrors();

    expect(Guest::find($this->reservation->guest_id))
        ->name->toBe('Budi Santoso')
        ->phone->toBe('081299990000');

    $this->actingAs(owner())->get('/audit?type=reservasi')
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.data.0.action', '· Data tamu diubah')
            ->where('activities.data.0.changes.0', ['field' => 'nama', 'old' => 'Budi Santso', 'new' => 'Budi Santoso'])
            ->where('activities.data.0.changes.1', ['field' => 'nomor HP', 'old' => '081234567890', 'new' => '081299990000']));
});

test('perubahan berlaku di semua reservasi tamu yang sama', function () {
    $second = book(roomNumber($this->property, '102'), inDays(5), inDays(6), 'Budi Santso', '081234567890');

    $this->actingAs($this->resepsionis)->put($this->url, ['name' => 'Budi Santoso', 'phone' => '081234567890']);

    expect($second->fresh()->guest->name)->toBe('Budi Santoso');
});

test('tanpa perubahan tidak menambah catatan audit', function () {
    $this->actingAs($this->resepsionis)->put($this->url, ['name' => 'Budi Santso', 'phone' => '081234567890']);

    expect(Activity::query()->where('description', 'Data tamu diubah')->count())->toBe(0);
});

test('resepsionis properti lain tidak bisa mengubah tamu', function () {
    $other = receptionist(propertyWithRooms());

    $response = $this->actingAs($other)->put($this->url, ['name' => 'Diganti']);

    expect($response->status())->toBeIn([403, 404])
        ->and(Guest::find($this->reservation->guest_id)->name)->toBe('Budi Santso');
});

test('nama wajib dan nomor HP divalidasi', function () {
    $this->actingAs($this->resepsionis)->put($this->url, ['name' => '', 'phone' => 'abc'])
        ->assertSessionHasErrors(['name', 'phone']);
});
