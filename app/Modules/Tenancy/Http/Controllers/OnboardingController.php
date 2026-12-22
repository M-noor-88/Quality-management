<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The onboarding pipeline — every client that has not yet reached a working quality system, on the
 * stage it has actually got to.
 *
 * Onboarding is the phase the firm is paid for and the phase where a client goes quiet, yet until
 * now a new organization simply appeared in the Organizations list marked "In setup" and nothing
 * tracked how long it had been sitting there. This page exists to make that visible.
 *
 * Read-only and derived: no new tables, no stage column, no writes. The stages come from state the
 * hourly rollup already records (see PlatformAnalyticsData::pipelineRow). Consultant-scoped like
 * every other Console read (R2).
 */
final class OnboardingController
{
    public function index(): InertiaResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return Inertia::render('Platform/Onboarding/Index', [
            'pipeline' => PlatformAnalyticsData::pipeline($user),
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}
