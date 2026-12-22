<?php

declare(strict_types=1);

namespace App\Modules\Formula\Http\Controllers;

use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Formula\Actions\DeleteCalculatedFieldAction;
use App\Modules\Formula\Actions\UpdateCalculatedFieldAction;
use App\Modules\Formula\Exceptions\CircularFormulaReference;
use App\Modules\Formula\Exceptions\InvalidFormulaExpression;
use App\Modules\Formula\Exceptions\UnknownFieldReference;
use App\Modules\Formula\Http\Requests\PreviewFormulaRequest;
use App\Modules\Formula\Http\Requests\StoreCalculatedFieldRequest;
use App\Modules\Formula\Http\Requests\UpdateCalculatedFieldRequest;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Services\FormulaService;
use App\Modules\Structure\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Calculated-field management for an activity (admin-only via CalculatedFieldPolicy) — Wizard
 * Step 5a and the Activity page (Sprint 8) share these endpoints. Mutations redirect back, with
 * engine errors surfaced on `expression`; `preview` is the JSON endpoint the live editor calls
 * (the sanctioned exception to "no fetch in pages").
 */
final class CalculatedFieldController
{
    public function store(StoreCalculatedFieldRequest $request, Activity $activity, CreateCalculatedFieldAction $action): RedirectResponse
    {
        try {
            $action->execute($activity, $request->validated());
        } catch (InvalidFormulaExpression|UnknownFieldReference|CircularFormulaReference $e) {
            return back()->withErrors(['expression' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Calculated field added.');
    }

    public function update(UpdateCalculatedFieldRequest $request, CalculatedField $calculatedField, UpdateCalculatedFieldAction $action): RedirectResponse
    {
        try {
            $action->execute($calculatedField, $request->validated());
        } catch (InvalidFormulaExpression|UnknownFieldReference|CircularFormulaReference $e) {
            return back()->withErrors(['expression' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Calculated field updated.');
    }

    public function destroy(CalculatedField $calculatedField, DeleteCalculatedFieldAction $action): RedirectResponse
    {
        Gate::authorize('delete', $calculatedField);

        $dependents = $action->execute($calculatedField);

        if ($dependents !== []) {
            $names = implode(', ', array_map(static fn (array $d): string => $d['name'], $dependents));

            return back()->with('warning', "Calculated field deleted. These formulas now reference a missing field: {$names}.");
        }

        return back()->with('success', 'Calculated field deleted.');
    }

    public function preview(PreviewFormulaRequest $request, Activity $activity, FormulaService $service): JsonResponse
    {
        /** @var array<string, mixed> $samples */
        $samples = $request->validated('sample_values', []);
        $exclude = $request->integer('exclude_formula_id') ?: null;

        return response()->json(
            $service->preview($activity, (string) $request->validated('expression'), $samples, $exclude)
        );
    }
}
