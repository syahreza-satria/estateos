<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

const NIK = '3174012345678901';

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->resepsionis = receptionist($this->property);
    $this->reservation = book(roomNumber($this->property, '101'), inDays(0), inDays(2));
    $this->url = "/reservations/{$this->reservation->id}";
});

function saveIdentity(array $data = [])
{
    return test()->actingAs(test()->resepsionis)
        ->put(test()->url.'/identity', ['id_type' => 'KTP', 'id_number' => NIK, ...$data]);
}

test('resepsionis mencatat identitas lalu hanya melihat 4 digit terakhir', function () {
    saveIdentity()->assertSessionHasNoErrors();

    $this->actingAs($this->resepsionis)->get($this->url)
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservation.guest.id_type', 'KTP')
            ->where('reservation.guest.id_number', '•••• 8901'))
        ->assertDontSee(NIK);
});

test('owner melihat nomor lengkap', function () {
    saveIdentity();

    $this->actingAs(owner())->get($this->url)
        ->assertInertia(fn (Assert $page) => $page->where('reservation.guest.id_number', NIK));
});

test('nomor identitas tersimpan terenkripsi dan tidak masuk log audit', function () {
    saveIdentity();

    $stored = DB::table('guests')->where('id', $this->reservation->guest_id)->value('id_number');
    expect($stored)->not->toBeNull()->not->toContain(NIK)
        ->and(Activity::query()->get()->toJson())->not->toContain(NIK)
        ->and(Activity::query()->where('description', 'Identitas tamu dicatat')->count())->toBe(1);
});

test('log audit menyebut bahwa identitas dicatat', function () {
    saveIdentity();

    $this->actingAs(owner())->get('/audit?type=reservasi')
        ->assertInertia(fn (Assert $page) => $page->where('activities.data.0.action', '· Identitas tamu dicatat'));
});

test('jenis dan nomor identitas divalidasi', function () {
    saveIdentity(['id_type' => 'Kartu Pelajar'])->assertSessionHasErrors('id_type');
    saveIdentity(['id_number' => ''])->assertSessionHasErrors('id_number');
});
