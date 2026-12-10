<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToProperty;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable $check_in
 * @property CarbonImmutable $check_out
 */
#[Fillable(['reservation_id', 'property_id', 'room_id', 'check_in', 'check_out', 'rate', 'is_active'])]
class ReservationRoom extends Model
{
    use Audited;
    use BelongsToProperty;

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'rate' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return HasMany<ReservationRoomNight, $this> */
    public function nights(): HasMany
    {
        return $this->hasMany(ReservationRoomNight::class);
    }

    public function nightsCount(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }
}
