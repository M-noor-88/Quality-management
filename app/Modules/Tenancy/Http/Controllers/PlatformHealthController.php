<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformHealthData;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * System health — is the platform itself working, and what is it costing?
 *
 * Every other Console page reports on the clients. This one reports on the machinery that produces
 * those reports: whether the hourly rollup is still running, whether any client is silently being
 * skipped by it, whether background jobs are failing, what evidence storage has grown to, and how
 * many of the seats the portfolio pays for are actually used.
 *
 * Until now all of that was invisible. The worst case is specific and quiet: on the production host
 * one system cron drives `schedule:run`, which drives both the rollup and the short-lived queue
 * worker. If that cron dies, nothing errors — the Console simply keeps rendering the numbers from
 * whenever it last ran, indefinitely, with no indication that they stopped moving.
 *
 * **Super admin only**, enforced here as well as in the rail (R-4). Infrastructure state and the
 * firm's own cost and adoption figures are not a consultant's business.
 *
 * Read-only and derived from central tables the Console already reads: no new table, no new column,
 * no writes. Refreshing on demand reuses the dashboard's existing endpoint rather than adding a
 * second one that does the same thing.
 */
final class PlatformHealthController
{
    public function index(): InertiaResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        abort_unless($user->isSuperAdmin(), 403);

        return Inertia::render('Platform/Health/Index', [
            'health' => PlatformHealthData::build(),
        ]);
    }
}
