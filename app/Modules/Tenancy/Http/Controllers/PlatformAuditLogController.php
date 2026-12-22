<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The Platform Console audit log — the portfolio activity stream (onboarding, suspensions,
 * consultant assignments, dashboard visits…) that used to live at the foot of the dashboard,
 * now a page of its own. Read-only and **scoped to the signed-in staff member** (R2: super
 * admin sees the whole portfolio; a consultant only their assigned orgs).
 */
final class PlatformAuditLogController
{
    private const LIMIT = 100;

    public function index(): InertiaResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return Inertia::render('Platform/AuditLog/Index', [
            'entries' => PlatformAnalyticsData::activityFeed($user, self::LIMIT),
            'limit' => self::LIMIT,
        ]);
    }
}
