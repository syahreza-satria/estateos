<?php

namespace App\Enums;

enum ReservationSource: string
{
    case WalkIn = 'walk_in';
    case TeleponWa = 'telepon_wa';
    case Traveloka = 'traveloka';
    case TiketCom = 'tiket_com';
    case Agoda = 'agoda';
    case BookingCom = 'booking_com';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Walk-in',
            self::TeleponWa => 'Telepon / WA',
            self::Traveloka => 'Traveloka',
            self::TiketCom => 'Tiket.com',
            self::Agoda => 'Agoda',
            self::BookingCom => 'Booking.com',
            self::Lainnya => 'Lainnya',
        };
    }

    /** @return list<array{value: string, label: string, ota: bool}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label(), 'ota' => $s->isOta()], self::cases());
    }

    /** Sumber OTA wajib mencatat nomor booking OTA. */
    public function isOta(): bool
    {
        return in_array($this, [self::Traveloka, self::TiketCom, self::Agoda, self::BookingCom], true);
    }
}
