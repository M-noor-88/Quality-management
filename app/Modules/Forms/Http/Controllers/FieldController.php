<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Controllers;

use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Actions\DeleteFieldAction;
use App\Modules\Forms\Actions\ReorderFieldsAction;
use App\Modules\Forms\Actions\UpdateFieldAction;
use App\Modules\Forms\Exceptions\FieldTypeLockedException;
use App\Modules\Forms\Http\Requests\ReorderFieldsRequest;
use App\Modules\Forms\Http\Requests\StoreFieldRequest;
use App\Modules\Forms\Http\Requests\UpdateFieldRequest;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Support\FieldData;
use App\Modules\Formula\Support\CalculatedFieldData;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Support\ActivityScheduleData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Dynamic field management for an activity (admin-only via FieldPolicy) — Wizard Step 3 and
 * the standalone Activity page share these endpoints. Mutations redirect back.
 */
final class FieldController
{
    public function index(Activity $activity): InertiaResponse
    {
        Gate::authorize('viewAny', Field::class);

        $activity->load('process.managementSystem', 'process.department');

        return Inertia::render('Structure/ActivityFields', [
            'activity' => [
                'id' => $activity->id,
                'name' => $activity->name,
                'code' => $activity->code,
                'processName' => $activity->process?->name,
                'managementSystemName' => $activity->process?->managementSystem?->name,
                'departmentName' => $activity->process?->department?->name,
            ],
            'fields' => FieldData::forActivity($activity->id),
            'calculatedFields' => CalculatedFieldData::forActivity($activity->id),
            'schedule' => ActivityScheduleData::forActivity($activity->id),
            'scheduleFrequencies' => ActivityScheduleData::frequencyOptions(),
        ]);
    }

    public function store(StoreFieldRequest $request, Activity $activity, CreateFieldAction $action): RedirectResponse
    {
        $action->execute($activity->id, $request->validated());

        return back()->with('success', 'Field added.');
    }

    public function update(UpdateFieldRequest $request, Field $field, UpdateFieldAction $action): RedirectResponse
    {
        try {
            $action->execute($field, $request->validated());
        } catch (FieldTypeLockedException $e) {
            return back()->withErrors(['type' => $e->getMessage()]);
        }

        return back()->with('success', 'Field updated.');
    }

    public function destroy(Field $field, DeleteFieldAction $action): RedirectResponse
    {
        Gate::authorize('delete', $field);

        $action->execute($field);

        return back()->with('success', 'Field deleted.');
    }

    public function reorder(ReorderFieldsRequest $request, ReorderFieldsAction $action): RedirectResponse
    {
        $action->execute(
            $request->integer('activity_id'),
            array_map('intval', $request->array('ordered_ids')),
        );

        return back();
    }
}
