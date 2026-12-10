<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** @var list<int>|null */
    private ?array $accessiblePropertyIds = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Property, $this> */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class)->withTimestamps();
    }

    public function isOwner(): bool
    {
        return $this->hasRole(Role::Owner->value);
    }

    /**
     * ID properti yang boleh diakses. Query langsung ke pivot (bukan lewat
     * model Property) agar tidak rekursif dengan global scope.
     *
     * @return list<int>
     */
    public function accessiblePropertyIds(): array
    {
        return $this->accessiblePropertyIds ??= array_values(
            DB::table('property_user')
                ->where('user_id', $this->getKey())
                ->pluck('property_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    public function canAccessProperty(int $propertyId): bool
    {
        return $this->isOwner() || in_array($propertyId, $this->accessiblePropertyIds(), true);
    }

    public function forgetAccessibleProperties(): void
    {
        $this->accessiblePropertyIds = null;
    }
}
