<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Controllers;

use App\Modules\Findings\Actions\CreateCorrectiveActionAction;
use App\Modules\Findings\Actions\ImplementCapaAction;
use App\Modules\Findings\Exceptions\CorrectiveActionWorkflowError;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use App\Modules\Findings\Http\Requests\StoreCorrectiveActionRequest;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Corrective actions (CAPA) on a finding. Both endpoints require `edit` in the finding's department
 * (FindingPolicy::update) — the people working the finding. Illegal transitions redirect back with
 * an error.
 */
final class CorrectiveActionController
{
    public function store(StoreCorrectiveActionRequest $request, Finding $finding, CreateCorrectiveActionAction $action): RedirectResponse
    {
        Gate::authorize('update', $finding);

        try {
            $action->execute($finding, $request->validated(), $request->user());
        } catch (CorrectiveActionWorkflowError|IllegalFindingTransition $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('success', 'Corrective action added.');
    }

    public function implement(CorrectiveAction $correctiveAction, ImplementCapaAction $action): RedirectResponse
    {
        Gate::authorize('update', $correctiveAction->finding);

        try {
            $action->execute($correctiveAction);
        } catch (CorrectiveActionWorkflowError|IllegalFindingTransition $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('success', 'Corrective action implemented.');
    }
}
