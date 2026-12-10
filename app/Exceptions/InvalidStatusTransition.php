<?php

namespace App\Exceptions;

use App\Enums\ReservationStatus;
use DomainException;

class InvalidStatusTransition extends DomainException
{
    public static function between(ReservationStatus $from, ReservationStatus $to): self
    {
        return new self("Reservasi berstatus {$from->label()} tidak dapat diubah menjadi {$to->label()}.");
    }
}
