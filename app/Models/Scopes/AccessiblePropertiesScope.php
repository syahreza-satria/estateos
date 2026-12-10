<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Membatasi query ke properti yang boleh diakses user yang sedang login.
 * Owner melihat semua; peran lain hanya properti di tabel property_user.
 * Tanpa user login (console, seeder, queue) scope tidak membatasi.
 */
/** @implements Scope<Model> */
class AccessiblePropertiesScope implements Scope
{
    public function __construct(private readonly string $column = 'property_id') {}

    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isOwner()) {
            return;
        }

        $builder->whereIn($model->qualifyColumn($this->column), $user->accessiblePropertyIds());
    }
}
