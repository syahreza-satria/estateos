<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Jejak audit untuk reservasi, folio, pembayaran, harga, dan shift.
 * Hanya perubahan lewat model yang tercatat: jangan pakai insert/update massal pada model ini.
 */
trait Audited
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept(['created_at', 'updated_at', 'open_flag'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
