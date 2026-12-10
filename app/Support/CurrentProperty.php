<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Properti aktif untuk sesi ini. Dipilih user lewat selector, divalidasi
 * terhadap properti yang boleh diakses (global scope pada Property).
 */
class CurrentProperty
{
    public const SESSION_KEY = 'current_property_id';

    /** @return Collection<int, Property> */
    public static function options(): Collection
    {
        return Property::query()->where('is_active', true)->orderBy('name')->get();
    }

    public static function get(Request $request): ?Property
    {
        // Dipanggil beberapa kali per permintaan (controller dan props bersama).
        $options = $request->attributes->get(self::SESSION_KEY);
        if ($options === null) {
            $options = self::options();
            $request->attributes->set(self::SESSION_KEY, $options);
        }

        $id = $request->session()->get(self::SESSION_KEY);
        $current = $options->firstWhere('id', $id) ?? $options->first();

        if ($current && $current->getKey() !== $id) {
            $request->session()->put(self::SESSION_KEY, $current->getKey());
        }

        return $current;
    }

    public static function set(Request $request, Property $property): void
    {
        $request->session()->put(self::SESSION_KEY, $property->getKey());
    }
}
