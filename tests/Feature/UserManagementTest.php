<?php

use App\Models\Guest;
use App\Models\Property;
use App\Models\User;

test('owner dapat membuat resepsionis dengan beberapa properti', function () {
    $a = Property::factory()->create();
    $b = Property::factory()->create();
    $this->actingAs(owner());

    $this->post(route('users.store'), [
        'name' => 'Sari', 'email' => 'Sari@Example.test', 'password' => 'rahasia123',
        'role' => 'resepsionis', 'is_active' => true, 'property_ids' => [$a->id, $b->id],
    ])->assertRedirect(route('users.index'));

    $user = User::firstWhere('email', 'sari@example.test');
    expect($user->hasRole('resepsionis'))->toBeTrue()
        ->and($user->properties()->count())->toBe(2)
        ->and($user->accessiblePropertyIds())->toEqualCanonicalizing([$a->id, $b->id]);
});

test('resepsionis wajib memiliki minimal satu properti', function () {
    $this->actingAs(owner());

    $this->post(route('users.store'), [
        'name' => 'Sari', 'email' => 'sari@example.test', 'password' => 'rahasia123',
        'role' => 'resepsionis', 'is_active' => true,
    ])->assertSessionHasErrors('property_ids');
});

test('email harus unik dan kata sandi minimal 8 karakter', function () {
    $existing = User::factory()->create();
    $this->actingAs(owner());

    $this->post(route('users.store'), [
        'name' => 'X', 'email' => $existing->email, 'password' => 'pendek',
        'role' => 'owner', 'is_active' => true,
    ])->assertSessionHasErrors(['email', 'password']);
});

test('owner dapat mengubah penugasan properti dan menonaktifkan resepsionis', function () {
    $a = Property::factory()->create();
    $b = Property::factory()->create();
    $staff = receptionist($a);
    $this->actingAs(owner());

    $this->put(route('users.update', $staff), [
        'name' => $staff->name, 'email' => $staff->email, 'role' => 'resepsionis',
        'is_active' => false, 'property_ids' => [$b->id],
    ])->assertRedirect(route('users.index'));

    $staff->refresh();
    expect($staff->is_active)->toBeFalse()
        ->and($staff->properties()->pluck('properties.id')->all())->toBe([$b->id]);
});

test('kata sandi tidak berubah jika dikosongkan saat edit', function () {
    $staff = receptionist(Property::factory()->create());
    $hash = $staff->password;
    $this->actingAs(owner());

    $this->put(route('users.update', $staff), [
        'name' => 'Nama Baru', 'email' => $staff->email, 'role' => 'resepsionis',
        'is_active' => true, 'password' => '', 'property_ids' => $staff->properties()->pluck('properties.id')->all(),
    ])->assertSessionHasNoErrors();

    expect($staff->fresh()->password)->toBe($hash);
});

test('owner tidak dapat menonaktifkan atau menurunkan perannya sendiri', function () {
    $me = owner();
    $this->actingAs($me);

    $this->put(route('users.update', $me), [
        'name' => $me->name, 'email' => $me->email, 'role' => 'owner', 'is_active' => false,
    ])->assertSessionHasErrors('is_active');

    $this->put(route('users.update', $me), [
        'name' => $me->name, 'email' => $me->email, 'role' => 'resepsionis', 'is_active' => true, 'property_ids' => [],
    ])->assertSessionHasErrors('role');
});

test('resepsionis tidak dapat membuat user', function () {
    $this->actingAs(receptionist(Property::factory()->create()));

    $this->post(route('users.store'), [
        'name' => 'X', 'email' => 'x@example.test', 'password' => 'rahasia123', 'role' => 'owner', 'is_active' => true,
    ])->assertForbidden();

    expect(User::where('email', 'x@example.test')->exists())->toBeFalse();
});

test('id_number tamu tersimpan terenkripsi dan tidak ikut serialisasi', function () {
    $guest = Guest::create(['name' => 'Tamu', 'id_type' => 'ktp', 'id_number' => '3201234567890001']);

    expect(DB::table('guests')->value('id_number'))->not->toBe('3201234567890001')
        ->and($guest->fresh()->id_number)->toBe('3201234567890001')
        ->and($guest->toArray())->not->toHaveKey('id_number');
});
