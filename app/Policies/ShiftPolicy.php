<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function view(User $user, Shift $shift): bool
    {
        return $user->canAccessProperty($shift->property_id);
    }

    /** Tutup shift, catat pengeluaran/setoran, ajukan void. */
    public function operate(User $user, Shift $shift): bool
    {
        return $user->canAccessProperty($shift->property_id);
    }

    /** Konfirmasi setoran dan menyetujui void kas: hanya owner. */
    public function approve(User $user, Shift $shift): bool
    {
        return $user->isOwner();
    }
}
