<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\CurrentProperty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CurrentPropertyController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['property_id' => ['required', 'integer']]);

        // Global scope memastikan hanya properti yang boleh diakses yang ditemukan.
        $property = Property::query()->where('is_active', true)->whereKey($data['property_id'])->firstOrFail();
        Gate::authorize('view', $property);

        CurrentProperty::set($request, $property);

        return back();
    }
}
