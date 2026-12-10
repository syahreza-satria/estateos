<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Room $model): bool
    {
        return $user->canAccessProperty($model->property_id);
    }

    /** Master data hanya dikelola owner. */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Room $model): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Room $model): bool
    {
        return $user->isOwner();
    }
}
