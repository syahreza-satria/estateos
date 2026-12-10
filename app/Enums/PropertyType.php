<?php

namespace App\Enums;

enum PropertyType: string
{
    case Hotel = 'hotel';
    case Guesthouse = 'guesthouse';

    public function label(): string
    {
        return match ($this) {
            self::Hotel => 'Hotel',
            self::Guesthouse => 'Guesthouse',
        };
    }
}
