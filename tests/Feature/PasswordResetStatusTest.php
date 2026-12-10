<?php

use Inertia\Testing\AssertableInertia;

it('meneruskan pesan status ke halaman auth agar bisa ditampilkan', function (string $url) {
    $this->withSession(['status' => 'Tautan sudah dikirim.'])
        ->get($url)
        ->assertInertia(fn (AssertableInertia $page) => $page->where('status', 'Tautan sudah dikirim.'));
})->with(['/forgot-password', '/login']);
