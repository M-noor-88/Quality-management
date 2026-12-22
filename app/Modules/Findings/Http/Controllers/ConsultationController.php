<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Controllers;

use App\Modules\Findings\Actions\AcknowledgeNoteAction;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Findings\Support\ConsultationNotesData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The org-side Consultation page (tenant) — where an Org Admin/Manager reviews the recommendations
 * an assigned consultant left and acknowledges them. Route access is gated by `rbac:close` (admin +
 * manager), so Auditors/Contributors/Viewers never reach it; acknowledgment stamps who/when (R3.1).
 * Notes themselves are authored from the central Console (consultants have no tenant login).
 */
final class ConsultationController
{
    public function index(Request $request): InertiaResponse
    {
        return Inertia::render('Settings/Consultation/Index', [
            ...ConsultationNotesData::forIndex($request),
            'statuses' => ConsultationNotesData::statuses(),
        ]);
    }

    public function acknowledge(Request $request, ConsultationNote $note, AcknowledgeNoteAction $action): RedirectResponse
    {
        $action->execute($note, $request->user());

        return back()->with('success', 'Consultation note acknowledged.');
    }
}
