<?php

/**
 * Proses anak untuk test balapan: boot aplikasi, tunggu sampai waktu mulai bersama,
 * lalu coba memesan kamar yang sama. Mencetak OK / CONFLICT / ERROR ...
 *
 * Argumen: propertyId roomId checkIn checkOut startAtEpoch label
 */

use App\Enums\ReservationSource;
use App\Exceptions\RoomUnavailableException;
use App\Models\Property;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $propertyId, $roomId, $checkIn, $checkOut, $startAt, $label] = $argv;

$property = Property::findOrFail((int) $propertyId);
$service = $app->make(BookingService::class);

while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $service->create(
        $property,
        ['name' => "Tamu {$label}"],
        [['room_id' => (int) $roomId, 'check_in' => CarbonImmutable::parse($checkIn), 'check_out' => CarbonImmutable::parse($checkOut)]],
        ['source' => ReservationSource::WalkIn],
    );
    echo 'OK';
} catch (RoomUnavailableException) {
    echo 'CONFLICT';
} catch (Throwable $e) {
    echo 'ERROR '.get_class($e).': '.$e->getMessage();
}
