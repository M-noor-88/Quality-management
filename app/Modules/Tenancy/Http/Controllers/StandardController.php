<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Http\Requests\StandardRequest;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Standard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Manage the central catalog of standards (Sprint 17 follow-up) — super-admin only. Onboarding and
 * each tenant's setup pick from this list, so curating it here keeps the data clean (no more
 * free-text typos). Create / rename / activate-deactivate; no hard delete (a deactivated standard
 * just drops out of new dropdowns — existing string references are untouched).
 */
final class StandardController
{
    public function index(): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        // How many client organizations actually run each standard, read from the denormalized
        // rollup rather than by entering every tenant schema. `standards_in_use` is what the
        // client activated inside its workspace — the honest measure of "in use", and a stronger
        // signal than the primary standard picked once at onboarding.
        $usage = PlatformMetric::query()
            ->get()
            ->flatMap(static fn (PlatformMetric $m): array => $m->standards_in_use)
            ->countBy()
            ->map(static fn (int $count): int => $count)
            ->all();

        return Inertia::render('Platform/Standards/Index', [
            'standards' => Standard::query()
                ->ordered()
                ->get()
                ->map(static fn (Standard $s): array => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'isActive' => $s->is_active,
                    'orgCount' => (int) ($usage[$s->name] ?? 0),
                ])
                ->all(),
        ]);
    }

    public function store(StandardRequest $request): RedirectResponse
    {
        $name = $request->string('name')->value();

        Standard::query()->create([
            'name' => $name,
            'is_active' => true,
            'sort_order' => (int) Standard::query()->max('sort_order') + 1,
        ]);

        return back()->with('success', "“{$name}” was added to the catalog.");
    }

    public function update(StandardRequest $request, Standard $standard): RedirectResponse
    {
        $standard->update(['name' => $request->string('name')->value()]);

        return back()->with('success', 'Standard renamed.');
    }

    public function setActive(Request $request, Standard $standard): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $active = $request->boolean('active');
        $standard->update(['is_active' => $active]);

        return back()->with('success', $active ? 'Standard reactivated.' : 'Standard deactivated.');
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }
}
