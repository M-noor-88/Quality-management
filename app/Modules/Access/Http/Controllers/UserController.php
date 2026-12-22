<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Actions\UpdateUserAction;
use App\Modules\Access\Http\Requests\StoreUserRequest;
use App\Modules\Access\Http\Requests\UpdateUserRequest;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Tenant user management (admin-only via UserPolicy) = Wizard Step 4. Thin controller →
 * Actions; authorization is server-side on every action (R-4).
 */
final class UserController
{
    public function index(): InertiaResponse
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()->with(['role', 'departments:id,name'])->orderBy('name')->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role?->slug->label(),
                'status' => $u->status->value,
                'departments' => $u->departments->pluck('name'),
                'createdAt' => $u->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Settings/Users/Index', ['users' => $users]);
    }

    public function create(): InertiaResponse
    {
        Gate::authorize('create', User::class);

        return Inertia::render('Settings/Users/Create', [
            'roles' => $this->roles(),
            'departments' => $this->departments(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUserAction $action): RedirectResponse
    {
        $action->execute(
            $request->string('name')->value(),
            $request->string('email')->value(),
            $request->string('password')->value(),
            $request->integer('role_id'),
            $request->input('department_ids', []),
        );

        return redirect('/settings/users')->with('success', 'User created.');
    }

    public function edit(User $user): InertiaResponse
    {
        Gate::authorize('update', $user);

        return Inertia::render('Settings/Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'status' => $user->status->value,
                'department_ids' => $user->departmentIds(),
            ],
            'roles' => $this->roles(),
            'departments' => $this->departments(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $action): RedirectResponse
    {
        $action->execute(
            $user,
            $request->safe()->only(['name', 'email', 'role_id', 'status', 'password']),
            $request->input('department_ids', []),
        );

        return redirect('/settings/users')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);
        abort_if($user->is($request->user()), 403, 'You cannot delete your own account.');

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function roles(): Collection
    {
        return Role::query()->orderBy('id')->get()
            ->map(fn (Role $r) => ['id' => $r->id, 'name' => $r->slug->label()]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function departments(): Collection
    {
        return Department::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Department $d) => ['id' => $d->id, 'name' => $d->name]);
    }
}
