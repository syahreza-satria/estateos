<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $amount
 * @property int|null $void_shift_id
 */
#[Fillable(['property_id', 'shift_id', 'amount', 'description', 'created_by'])]
class CashExpense extends Model
{
    use Audited;
    use BelongsToProperty;
    use Voidable;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'void_requested_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
