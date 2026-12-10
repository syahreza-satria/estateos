<?php

namespace App\Http\Middleware;

use App\Support\CurrentProperty;
use App\Support\DeskSummary;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props yang dibagikan ke semua halaman.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->getRoleNames()->first(),
                    'is_owner' => $user->isOwner(),
                ] : null,
            ],
            'properties' => fn () => $user
                ? CurrentProperty::options()->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'type' => $p->type->value,
                ])->values()
                : [],
            'currentProperty' => fn () => $user
                ? CurrentProperty::get($request)?->only(['id', 'name'])
                : null,
            'desk' => function () use ($request, $user): ?array {
                $property = $user ? CurrentProperty::get($request) : null;

                return $property ? app(DeskSummary::class)->for($property) : null;
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
