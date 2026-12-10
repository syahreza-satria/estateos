<?php

namespace App\Models\Concerns;

use App\Models\Property;
use App\Models\Scopes\AccessiblePropertiesScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pasang pada setiap model operasional yang punya kolom property_id.
 */
trait BelongsToProperty
{
    public static function bootBelongsToProperty(): void
    {
        static::addGlobalScope(new AccessiblePropertiesScope('property_id'));
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
