<?php

use App\Enums\ReservationStatus as S;

it('hanya mengizinkan transisi status yang sah', function () {
    $allowed = [
        'tentatif' => ['terkonfirmasi', 'batal'],
        'terkonfirmasi' => ['menginap', 'batal', 'no_show'],
        'menginap' => ['check_out'],
        'check_out' => [],
        'batal' => [],
        'no_show' => [],
    ];

    foreach (S::cases() as $from) {
        foreach (S::cases() as $to) {
            expect($from->canTransitionTo($to))
                ->toBe(in_array($to->value, $allowed[$from->value], true), "{$from->value} -> {$to->value}");
        }
    }
});

it('hanya batal dan no_show yang membebaskan kamar', function () {
    $releasing = array_filter(S::cases(), fn (S $s) => $s->releasesRoom());

    expect(array_map(fn (S $s) => $s->value, array_values($releasing)))->toBe(['batal', 'no_show']);
});

it('hanya tentatif dan terkonfirmasi yang boleh dijadwal ulang', function () {
    $ok = array_filter(S::cases(), fn (S $s) => $s->isReschedulable());

    expect(array_map(fn (S $s) => $s->value, array_values($ok)))->toBe(['tentatif', 'terkonfirmasi']);
});
