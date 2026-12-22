<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Http\Requests\StoreLeadRequest;
use App\Modules\Tenancy\Models\Lead;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Contact-form enquiries. `store` is **public** (the marketing site is unauthenticated) and
 * rate-limited at the route; everything else is the super admin's inbox (Anchor §5.2 — only QMS
 * staff follow up on prospects). Marking a lead handled stamps who/when so the queue stays accurate.
 */
final class LeadController
{
    /** Public: accept a Contact-us submission. Redirects back so the page shows its thank-you state. */
    public function store(StoreLeadRequest $request): RedirectResponse
    {
        Lead::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->value(),
            'company' => $request->filled('company') ? $request->string('company')->trim()->value() : null,
            'message' => $request->string('message')->trim()->value(),
        ]);

        return back()->with('success', 'Thanks — we received your message and will be in touch.');
    }

    /** Super-admin inbox: newest first, with a new-vs-handled split. */
    public function index(): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $leads = Lead::query()
            ->with('handledBy:id,name')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Platform/Leads/Index', [
            'leads' => $leads->map(static fn (Lead $lead): array => [
                'id' => $lead->id,
                'name' => $lead->name,
                'email' => $lead->email,
                'company' => $lead->company,
                'message' => $lead->message,
                'handledAt' => $lead->handled_at?->toIso8601String(),
                'handledBy' => $lead->handledBy?->name,
                'createdAt' => $lead->created_at?->toIso8601String(),
            ])->all(),
            'newCount' => $leads->whereNull('handled_at')->count(),
        ]);
    }

    /** Toggle a lead's handled state (idempotent), stamping who acted. */
    public function setHandled(Lead $lead): RedirectResponse
    {
        $user = $this->user();
        abort_unless($user->isSuperAdmin(), 403);

        if ($lead->handled_at === null) {
            $lead->update(['handled_at' => now(), 'handled_by' => $user->id]);

            return back()->with('success', 'Lead marked handled.');
        }

        $lead->update(['handled_at' => null, 'handled_by' => null]);

        return back()->with('success', 'Lead reopened.');
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }
}
