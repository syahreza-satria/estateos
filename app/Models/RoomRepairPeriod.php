<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable $started_on
 * @property CarbonImmutable|null $ended_on
 */
#[Fillable(['property_id', 'room_id', 'started_on', 'ended_on'])]
class RoomRepairPeriod extends Model
{
    use BelongsToProperty;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['started_on' => 'date', 'ended_on' => 'date'];
    }

    public function covers(string $date): bool
    {
        return $this->started_on->toDateString() <= $date
            && ($this->ended_on === null || $date < $this->ended_on->toDateString());
    }
}
