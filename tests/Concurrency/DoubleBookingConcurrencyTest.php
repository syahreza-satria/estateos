<?php

use App\Models\ReservationRoomNight;
use Database\Seeders\RoleSeeder;

// Data test ini di-commit sungguhan, jadi bersihkan agar tidak bocor ke test lain.
afterEach(fn () => $this->truncateTablesForAllConnections());

/** @param list<string> $results @return array<string, int> */
function outcomes(array $results): array
{
    $counts = array_count_values($results);
    ksort($counts);

    return $counts;
}

/**
 * Menjalankan beberapa proses PHP terpisah (koneksi database terpisah) yang berebut
 * kamar dan tanggal yang sama pada detik yang sama. Tepat satu boleh menang.
 *
 * @return list<string>
 */
function raceToBook(int $propertyId, int $roomId, string $in, string $out, int $contenders): array
{
    $startAt = microtime(true) + 4.0; // beri waktu semua proses selesai boot
    $env = array_merge(getenv(), [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => config('database.connections.mysql.database'),
    ]);

    $procs = [];
    for ($i = 1; $i <= $contenders; $i++) {
        $cmd = [PHP_BINARY, base_path('tests/Support/book_concurrently.php'), $propertyId, $roomId, $in, $out, sprintf('%.3f', $startAt), (string) $i];
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env);
        $procs[] = [$proc, $pipes];
    }

    $results = [];
    foreach ($procs as [$proc, $pipes]) {
        $results[] = trim(stream_get_contents($pipes[1]).stream_get_contents($pipes[2]));
        proc_close($proc);
    }

    return $results;
}

test('lima proses yang memesan kamar dan malam yang sama: tepat satu menang', function () {
    $this->seed(RoleSeeder::class);
    $property = propertyWithRooms(2);
    $room = roomNumber($property, '101');
    $in = inDays(10)->toDateString();
    $out = inDays(13)->toDateString();

    $results = raceToBook($property->id, $room->id, $in, $out, 5);

    expect(outcomes($results))->toBe(['CONFLICT' => 4, 'OK' => 1], implode(' | ', $results));
    expect(ReservationRoomNight::where('room_id', $room->id)->where('active_flag', 1)->count())->toBe(3);
})->skip(! function_exists('proc_open'), 'proc_open tidak tersedia');

test('rentang yang bertumpang tindih sebagian dari proses berbeda tetap tidak bisa menang bersamaan', function () {
    $this->seed(RoleSeeder::class);
    $property = propertyWithRooms(1);
    $room = roomNumber($property, '101');

    // Tiga proses dengan rentang saling tumpang tindih pada malam ke-12.
    $startAt = microtime(true) + 4.0;
    $ranges = [[10, 13], [12, 15], [11, 14]];
    $procs = [];
    foreach ($ranges as $i => [$a, $b]) {
        $cmd = [PHP_BINARY, base_path('tests/Support/book_concurrently.php'), $property->id, $room->id, inDays($a)->toDateString(), inDays($b)->toDateString(), sprintf('%.3f', $startAt), (string) $i];
        $env = array_merge(getenv(), ['APP_ENV' => 'testing', 'DB_DATABASE' => config('database.connections.mysql.database')]);
        $procs[] = [proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env), $pipes];
    }
    $results = [];
    foreach ($procs as [$proc, $pipes]) {
        $results[] = trim(stream_get_contents($pipes[1]).stream_get_contents($pipes[2]));
        proc_close($proc);
    }

    expect(outcomes($results))->toBe(['CONFLICT' => 2, 'OK' => 1], implode(' | ', $results));

    // Tidak boleh ada malam yang terisi dua kali.
    $duplicates = ReservationRoomNight::where('active_flag', 1)->selectRaw('night, COUNT(*) c')->groupBy('night')->having('c', '>', 1)->count();
    expect($duplicates)->toBe(0);
})->skip(! function_exists('proc_open'), 'proc_open tidak tersedia');
