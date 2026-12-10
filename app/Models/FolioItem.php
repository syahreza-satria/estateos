<?php

namespace App\Models;

use App\Enums\FolioItemType;
use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\Voidable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property FolioItemType $type
 * @property int $amount
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $service_date
 */
#[Fillable([
    'property_id', 'reservation_id', 'reservation_room_id', 'type', 'description', 'service_date',
    'amount', 'created_by', 'approved_at', 'approved_by',
])]
class FolioItem extends Model
{
    use Audited;
    use BelongsToProperty;
    use Voidable;

    protected function casts(): array
    {
        return [
            'type' => FolioItemType::class,
            'service_date' => 'date',
            'amount' => 'integer',
            'approved_at' => 'immutable_datetime',
            'void_requested_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
        ];
    }

    /** Diskon di atas batas yang belum disetujui owner (belum mengurangi tagihan). */
    public function isPendingApproval(): bool
    {
        return $this->type === FolioItemType::Diskon && $this->approved_at === null && ! $this->isVoided();
    }

    /** Biaya kamar dibuat otomatis dari reservation_rooms; tidak dikoreksi lewat void manual. */
    public function isVoidable(): bool
    {
        return $this->type !== FolioItemType::Kamar && ! $this->isVoided();
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
