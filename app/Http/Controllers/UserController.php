<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('users/index', [
            'users' => User::query()->with(['roles:id,name', 'properties:id,name'])->orderBy('name')->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->getRoleNames()->first(),
                    'is_active' => $u->is_active,
                    'properties' => $u->isOwner() ? [] : $u->properties->pluck('name')->all(),
                ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('users/form', $this->formProps(null));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'is_active' => $data['is_active'],
        ]);
        $this->syncAccess($user, $data);

        return to_route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('users/form', $this->formProps($user));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validated();
        $user->fill([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'is_active' => $data['is_active'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        $this->syncAccess($user, $data);

        return to_route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    /** @param array<string, mixed> $data */
    private function syncAccess(User $user, array $data): void
    {
        $user->syncRoles([$data['role']]);
        $user->properties()->sync($data['role'] === Role::Owner->value ? [] : ($data['property_ids'] ?? []));
        $user->forgetAccessibleProperties();
    }

    /** @return array<string, mixed> */
    private function formProps(?User $user): array
    {
        return [
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first(),
                'is_active' => $user->is_active,
                'property_ids' => $user->properties()->pluck('properties.id')->all(),
            ] : null,
            'roles' => array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], Role::cases()),
            'allProperties' => Property::query()->orderBy('name')->get(['id', 'name']),
            'isSelf' => $user?->is(request()->user()) ?? false,
        ];
    }
}
