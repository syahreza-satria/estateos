<?php

namespace App\Models;

use App\Enums\PropertyType;
use App\Models\Concerns\Audited;
use App\Models\Scopes\AccessiblePropertiesScope;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PropertyType $type
 */
#[Fillable([
    'name', 'type', 'address', 'checkin_time', 'checkout_time',
    'tax_percent', 'service_percent', 'price_includes_tax', 'discount_limit_percent', 'is_active',
])]
class Property extends Model
{
    use Audited;

    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope(new AccessiblePropertiesScope('id'));
    }

    protected function casts(): array
    {
        return [
            'type' => PropertyType::class,
            'tax_percent' => 'decimal:2',
            'service_percent' => 'decimal:2',
            'price_includes_tax' => 'boolean',
            'discount_limit_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<RoomType, $this> */
    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
