<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;

#[Fillable(['name', 'phone', 'id_type', 'id_number'])]
#[Hidden(['id_number'])]
class Guest extends Model
{
    protected function casts(): array
    {
        return [
            'id_number' => 'encrypted',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** @return HasManyThrough<ReservationRoom, Reservation, $this> */
    public function stays(): HasManyThrough
    {
        return $this->hasManyThrough(ReservationRoom::class, Reservation::class);
    }

    /** Hanya angka, agar tamu yang sama dikenali walau format penulisannya beda. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits === '' || $digits === null ? null : $digits;
    }

    /**
     * Tamu yang boleh dilihat user: owner semua, selain itu hanya tamu yang
     * punya reservasi di properti yang boleh diakses.
     *
     * @param  Builder<Guest>  $query
     */
    public function scopeAccessible(Builder $query): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isOwner()) {
            return;
        }

        $query->whereIn(
            'guests.id',
            Reservation::withoutGlobalScopes()
                ->whereIn('property_id', $user->accessiblePropertyIds())
                ->select('guest_id'),
        );
    }
}
