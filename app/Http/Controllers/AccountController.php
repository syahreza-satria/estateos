<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function password(): Response
    {
        return Inertia::render('account/password');
    }
}
