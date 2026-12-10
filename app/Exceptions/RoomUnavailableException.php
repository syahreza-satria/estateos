<?php

namespace App\Exceptions;

use Carbon\CarbonInterface;
use DomainException;

class RoomUnavailableException extends DomainException
{
    public static function forRoom(string $roomNumber, CarbonInterface $firstNight, CarbonInterface $lastNight): self
    {
        $range = $firstNight->isSameDay($lastNight)
            ? $firstNight->translatedFormat('j M Y')
            : $firstNight->translatedFormat('j M').' – '.$lastNight->translatedFormat('j M Y');

        return new self("Kamar {$roomNumber} sudah terisi pada {$range}. Pilih kamar atau tanggal lain.");
    }

    public static function underRepair(string $roomNumber): self
    {
        return new self("Kamar {$roomNumber} sedang dalam perbaikan dan tidak dapat dipesan.");
    }
}
