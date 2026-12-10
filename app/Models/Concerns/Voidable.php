<?php

namespace App\Models\Concerns;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Folio item dan pembayaran tidak pernah dihapus: koreksi lewat void dengan alasan.
 * Kolom: void_requested_at/by, voided_at, void_reason, voided_by.
 *
 * @property CarbonImmutable|null $voided_at
 * @property CarbonImmutable|null $void_requested_at
 * @property string|null $void_reason
 */
trait Voidable
{
    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function hasVoidRequest(): bool
    {
        return $this->void_requested_at !== null && $this->voided_at === null;
    }

    /** @param  Builder<static>  $query */
    public function scopeActive($query): void
    {
        $query->whereNull('voided_at');
    }

    /** @return BelongsTo<User, $this> */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
