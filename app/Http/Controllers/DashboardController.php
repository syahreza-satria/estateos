<?php

namespace App\Http\Controllers;

use App\Support\OwnerDashboard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, OwnerDashboard $dashboard): Response|RedirectResponse
    {
        // Halaman utama resepsionis adalah kalender.
        if (! $request->user()?->isOwner()) {
            return to_route('calendar');
        }

        return Inertia::render('dashboard', $dashboard->today());
    }
}
