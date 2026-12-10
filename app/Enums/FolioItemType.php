<?php

namespace App\Enums;

enum FolioItemType: string
{
    case Kamar = 'kamar';
    case Tambahan = 'tambahan';
    case Diskon = 'diskon';

    public function label(): string
    {
        return match ($this) {
            self::Kamar => 'Kamar',
            self::Tambahan => 'Biaya tambahan',
            self::Diskon => 'Diskon',
        };
    }
}
