<?php

namespace App\Models;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToProperty;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ReservationStatus $status
 * @property ReservationSource $source
 * @property CarbonImmutable|null $checked_in_at
 * @property CarbonImmutable|null $checked_out_at
 * @property CarbonImmutable|null $checkout_requested_at
 * @property int $receivable_amount
 * @property string|null $tax_percent
 * @property string|null $service_percent
 * @property bool|null $price_includes_tax
 */
#[Fillable(['property_id', 'guest_id', 'source', 'ota_ref', 'status', 'adults', 'notes', 'created_by', 'checked_in_at', 'checked_out_at', 'checkout_requested_at', 'checkout_requested_by', 'receivable_amount', 'receivable_approved_by', 'tax_percent', 'service_percent', 'price_includes_tax'])]
class Reservation extends Model
{
    use Audited;
    use BelongsToProperty;

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'source' => ReservationSource::class,
            'adults' => 'integer',
            'checked_in_at' => 'immutable_datetime',
            'checked_out_at' => 'immutable_datetime',
            'checkout_requested_at' => 'immutable_datetime',
            'receivable_amount' => 'integer',
            'tax_percent' => 'decimal:2',
            'service_percent' => 'decimal:2',
            'price_includes_tax' => 'boolean',
        ];
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /** @return HasMany<ReservationRoom, $this> */
    public function roomStays(): HasMany
    {
        return $this->hasMany(ReservationRoom::class);
    }

    /** @return HasMany<FolioItem, $this> */
    public function folioItems(): HasMany
    {
        return $this->hasMany(FolioItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
