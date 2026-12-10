<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

test('tamu diarahkan ke halaman login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('halaman login dapat dibuka', function () {
    $this->get(route('login'))->assertOk();
});

test('user aktif dapat login dan logout', function () {
    $user = User::factory()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/');
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    $this->assertGuest();
});

test('kata sandi salah ditolak', function () {
    $user = User::factory()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'salah'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user nonaktif tidak dapat login', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user yang dinonaktifkan saat sedang login langsung dikeluarkan', function () {
    $user = owner();
    $this->actingAs($user)->get('/')->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user->fresh())->get('/')->assertRedirect(route('login'));
});

test('tidak ada registrasi publik', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'x', 'email' => 'x@x.test', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertStatus(404);
});

test('user dapat mengganti kata sandi sendiri', function () {
    $user = owner();

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'password',
        'password' => 'sandibaru123',
        'password_confirmation' => 'sandibaru123',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('sandibaru123', $user->fresh()->password))->toBeTrue();
});
