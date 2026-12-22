<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Controllers;

use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Actions\DeleteProcessAction;
use App\Modules\Structure\Actions\ReorderProcessAction;
use App\Modules\Structure\Actions\UpdateProcessAction;
use App\Modules\Structure\Http\Requests\ReorderProcessRequest;
use App\Modules\Structure\Http\Requests\StoreProcessRequest;
use App\Modules\Structure\Http\Requests\UpdateProcessRequest;
use App\Modules\Structure\Models\Process;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Processes (admin-only) — the IMS intersection (D8). Mutations redirect back; the page
 * re-renders the tree from fresh server props.
 */
final class ProcessController
{
    public function store(StoreProcessRequest $request, CreateProcessAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Process added.');
    }

    public function update(UpdateProcessRequest $request, Process $process, UpdateProcessAction $action): RedirectResponse
    {
        $action->execute($process, $request->validated());

        return back()->with('success', 'Process updated.');
    }

    public function destroy(Process $process, DeleteProcessAction $action): RedirectResponse
    {
        Gate::authorize('delete', $process);

        $action->execute($process);

        return back()->with('success', 'Process deleted.');
    }

    public function reorder(ReorderProcessRequest $request, ReorderProcessAction $action): RedirectResponse
    {
        $action->execute(
            $request->integer('management_system_id'),
            $request->integer('department_id'),
            array_map('intval', $request->array('ordered_ids')),
        );

        return back();
    }
}
