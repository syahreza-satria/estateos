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
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable|null $closed_at
 * @property int $opening_cash
 * @property int|null $counted_cash
 * @property int|null $expected_cash
 * @property int|null $difference
 */
#[Fillable([
    'property_id', 'user_id', 'opened_at', 'opening_cash', 'closed_at', 'closed_by',
    'counted_cash', 'expected_cash', 'difference', 'note', 'open_flag',
])]
class Shift extends Model
{
    use Audited;
    use BelongsToProperty;

    protected function casts(): array
    {
        return [
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'opening_cash' => 'integer',
            'counted_cash' => 'integer',
            'expected_cash' => 'integer',
            'difference' => 'integer',
        ];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<CashExpense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(CashExpense::class);
    }

    /** @return HasMany<CashDeposit, $this> */
    public function deposits(): HasMany
    {
        return $this->hasMany(CashDeposit::class);
    }
}
