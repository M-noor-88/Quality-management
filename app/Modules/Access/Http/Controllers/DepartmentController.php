<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\DeleteDepartmentAction;
use App\Modules\Access\Actions\UpdateDepartmentAction;
use App\Modules\Access\Http\Requests\StoreDepartmentRequest;
use App\Modules\Access\Http\Requests\UpdateDepartmentRequest;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Tenant department management (admin-only via DepartmentPolicy) = Wizard Step 1b.
 */
final class DepartmentController
{
    public function index(): InertiaResponse
    {
        Gate::authorize('viewAny', Department::class);

        $departments = Department::query()
            ->with('manager:id,name')
            ->withCount('users')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Department $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'code' => $d->code,
                'managerId' => $d->manager_id,
                'manager' => $d->manager?->name,
                'plannedUserCount' => $d->planned_user_count,
                'usersCount' => $d->users_count,
            ]);

        return Inertia::render('Settings/Departments/Index', [
            'departments' => $departments,
            'managers' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name]),
        ]);
    }

    public function store(StoreDepartmentRequest $request, CreateDepartmentAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Department created.');
    }

    public function update(UpdateDepartmentRequest $request, Department $department, UpdateDepartmentAction $action): RedirectResponse
    {
        $action->execute($department, $request->validated());

        return back()->with('success', 'Department updated.');
    }

    public function destroy(Department $department, DeleteDepartmentAction $action): RedirectResponse
    {
        Gate::authorize('delete', $department);

        $action->execute($department);

        return back()->with('success', 'Department deleted.');
    }
}
