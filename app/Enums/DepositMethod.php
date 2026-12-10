<?php

namespace App\Enums;

enum DepositMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Diserahkan tunai',
            self::Transfer => 'Transfer bank',
        };
    }
}
