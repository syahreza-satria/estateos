<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Resepsionis = 'resepsionis';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Resepsionis => 'Resepsionis',
        };
    }
}
