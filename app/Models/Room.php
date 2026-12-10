<?php

namespace App\Models;

use App\Enums\RoomStatus;
use App\Models\Concerns\BelongsToProperty;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property RoomStatus $status
 */
#[Fillable(['property_id', 'room_type_id', 'number', 'floor', 'status'])]
class Room extends Model
{
    use BelongsToProperty;

    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /** Catat riwayat perbaikan untuk laporan okupansi. */
    protected static function booted(): void
    {
        static::saved(function (Room $room): void {
            if (! $room->wasRecentlyCreated && ! $room->wasChanged('status')) {
                return;
            }

            $open = RoomRepairPeriod::withoutGlobalScopes()->where('room_id', $room->id)->whereNull('ended_on');

            if ($room->status !== RoomStatus::Perbaikan) {
                $open->update(['ended_on' => now()->toDateString()]);
            } elseif (! $open->exists()) {
                RoomRepairPeriod::create([
                    'property_id' => $room->property_id,
                    'room_id' => $room->id,
                    'started_on' => now()->toDateString(),
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'status' => RoomStatus::class,
        ];
    }

    /** @return BelongsTo<RoomType, $this> */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
