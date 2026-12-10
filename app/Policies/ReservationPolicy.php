<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->canAccessProperty($reservation->property_id);
    }

    /** Reservasi dibuat di properti aktif, yang selalu berasal dari properti yang boleh diakses. */
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->canAccessProperty($reservation->property_id);
    }

    /** Persetujuan void, diskon besar, dan check-out belum lunas: hanya owner. */
    public function approve(User $user, Reservation $reservation): bool
    {
        return $user->isOwner() && $user->canAccessProperty($reservation->property_id);
    }
}
