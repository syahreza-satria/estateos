<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Siap = 'siap';
    case Terisi = 'terisi';
    case Perbaikan = 'perbaikan';

    public function label(): string
    {
        return match ($this) {
            self::Siap => 'Siap',
            self::Terisi => 'Terisi',
            self::Perbaikan => 'Perbaikan',
        };
    }
}
