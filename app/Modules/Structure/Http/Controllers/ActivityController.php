<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Controllers;

use App\Modules\Structure\Actions\CloseActivityAction;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\DeleteActivityAction;
use App\Modules\Structure\Actions\ReorderActivityAction;
use App\Modules\Structure\Actions\UpdateActivityAction;
use App\Modules\Structure\Enums\ActivityStatus;
use App\Modules\Structure\Http\Requests\ReorderActivityRequest;
use App\Modules\Structure\Http\Requests\StoreActivityRequest;
use App\Modules\Structure\Http\Requests\UpdateActivityRequest;
use App\Modules\Structure\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Activities (admin-only) — leaves of the structure tree. Mutations redirect back.
 */
final class ActivityController
{
    public function store(StoreActivityRequest $request, CreateActivityAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Activity added.');
    }

    public function update(UpdateActivityRequest $request, Activity $activity, UpdateActivityAction $action): RedirectResponse
    {
        $action->execute($activity, $request->validated());

        return back()->with('success', 'Activity updated.');
    }

    public function destroy(Activity $activity, DeleteActivityAction $action): RedirectResponse
    {
        Gate::authorize('delete', $activity);

        $action->execute($activity);

        return back()->with('success', 'Activity deleted.');
    }

    public function reorder(ReorderActivityRequest $request, ReorderActivityAction $action): RedirectResponse
    {
        $action->execute(
            $request->integer('process_id'),
            array_map('intval', $request->array('ordered_ids')),
        );

        return back();
    }

    public function close(Activity $activity, CloseActivityAction $action): RedirectResponse
    {
        Gate::authorize('update', $activity);

        $action->execute($activity, ActivityStatus::Closed);

        return back()->with('success', 'Activity closed.');
    }

    public function reopen(Activity $activity, CloseActivityAction $action): RedirectResponse
    {
        Gate::authorize('update', $activity);

        $action->execute($activity, ActivityStatus::Open);

        return back()->with('success', 'Activity reopened.');
    }
}
