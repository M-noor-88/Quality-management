<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\CoverageData;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Coverage — who is serving whom, how recently, and whether the roster can absorb it.
 *
 * Assignment already existed, buried in a panel on each organization's profile; answering "is
 * anyone actually looking after this client" meant opening every client in turn. This page reads
 * the assignment table beside the visit history the audit trail has been recording all along
 * (R3.1) and states the two facts nobody could see: which clients have no consultant, and which
 * have one who has not opened them in weeks.
 *
 * **Super admin only.** Another consultant's workload — and the firm's spare capacity — is not a
 * consultant's business; the rail already hides the entry, and this is the server-side half of the
 * same rule (R-4: never trust the client to enforce scope).
 *
 * Read-only and derived: no new table, no new column, no writes.
 */
final class CoverageController
{
    public function index(): InertiaResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        abort_unless($user->isSuperAdmin(), 403);

        return Inertia::render('Platform/Coverage/Index', [
            'coverage' => CoverageData::forUser($user),
        ]);
    }
}
