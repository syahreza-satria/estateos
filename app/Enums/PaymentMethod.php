<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Qris = 'qris';
    case Kartu = 'kartu';
    case OtaPrepaid = 'ota_prepaid';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
            self::Qris => 'QRIS',
            self::Kartu => 'Kartu',
            self::OtaPrepaid => 'Prabayar OTA',
        };
    }
}
