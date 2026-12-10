<?php

namespace App\Policies;

use App\Models\RoomType;
use App\Models\User;

class RoomTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RoomType $model): bool
    {
        return $user->canAccessProperty($model->property_id);
    }

    /** Master data hanya dikelola owner. */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, RoomType $model): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, RoomType $model): bool
    {
        return $user->isOwner();
    }
}
