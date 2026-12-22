<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Controllers;

use App\Modules\Structure\Actions\ArchiveManagementSystemAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\UpdateManagementSystemAction;
use App\Modules\Structure\Enums\MsStatus;
use App\Modules\Structure\Http\Requests\StoreManagementSystemRequest;
use App\Modules\Structure\Http\Requests\UpdateManagementSystemRequest;
use App\Modules\Structure\Models\ManagementSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Management systems / standards (admin-only via StructurePolicy) — Wizard Step 1a. Renders
 * through the structure pages; these endpoints mutate and redirect back.
 */
final class ManagementSystemController
{
    public function store(StoreManagementSystemRequest $request, CreateManagementSystemAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Management system added.');
    }

    public function update(UpdateManagementSystemRequest $request, ManagementSystem $managementSystem, UpdateManagementSystemAction $action): RedirectResponse
    {
        $action->execute($managementSystem, $request->validated());

        return back()->with('success', 'Management system updated.');
    }

    public function archive(ManagementSystem $managementSystem, ArchiveManagementSystemAction $action): RedirectResponse
    {
        Gate::authorize('update', $managementSystem);

        $action->execute($managementSystem, MsStatus::Archived);

        return back()->with('success', 'Management system archived.');
    }

    public function activate(ManagementSystem $managementSystem, ArchiveManagementSystemAction $action): RedirectResponse
    {
        Gate::authorize('update', $managementSystem);

        $action->execute($managementSystem, MsStatus::Active);

        return back()->with('success', 'Management system reactivated.');
    }
}
