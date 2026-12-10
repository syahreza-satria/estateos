<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Baris pengaman anti double booking. Hanya boleh ditulis oleh BookingService.
 */
#[Fillable(['reservation_room_id', 'room_id', 'night', 'active_flag'])]
class ReservationRoomNight extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['night' => 'date'];
    }
}
