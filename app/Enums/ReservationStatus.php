<?php

namespace App\Enums;

/**
 * State machine status reservasi:
 *   tentatif -> terkonfirmasi -> menginap -> check_out
 *   tentatif | terkonfirmasi -> batal
 *   terkonfirmasi -> no_show
 */
enum ReservationStatus: string
{
    case Tentatif = 'tentatif';
    case Terkonfirmasi = 'terkonfirmasi';
    case Menginap = 'menginap';
    case CheckOut = 'check_out';
    case Batal = 'batal';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Tentatif => 'Tentatif',
            self::Terkonfirmasi => 'Terkonfirmasi',
            self::Menginap => 'Menginap',
            self::CheckOut => 'Check-out',
            self::Batal => 'Batal',
            self::NoShow => 'No-show',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Tentatif => [self::Terkonfirmasi, self::Batal],
            self::Terkonfirmasi => [self::Menginap, self::Batal, self::NoShow],
            self::Menginap => [self::CheckOut],
            self::CheckOut, self::Batal, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Status yang membebaskan kamar (is_active = false). */
    public function releasesRoom(): bool
    {
        return $this === self::Batal || $this === self::NoShow;
    }

    /** Status yang masih bisa dijadwal ulang (ubah kamar/tanggal). */
    public function isReschedulable(): bool
    {
        return $this === self::Tentatif || $this === self::Terkonfirmasi;
    }
}
