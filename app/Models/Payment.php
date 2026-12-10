<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property PaymentMethod $method
 * @property int $amount
 * @property int $receipt_no
 * @property int|null $shift_id
 */
#[Fillable([
    'property_id', 'reservation_id', 'shift_id', 'method', 'amount', 'bank', 'proof_path', 'receipt_no', 'received_by',
])]
class Payment extends Model
{
    use Audited;
    use BelongsToProperty;
    use Voidable;

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'integer',
            'receipt_no' => 'integer',
            'void_requested_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
        ];
    }

    /** Nomor kuitansi tampil, urut per properti: KW-003-000012. */
    public function receiptNumber(): string
    {
        return sprintf('KW-%03d-%06d', $this->property_id, $this->receipt_no);
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
