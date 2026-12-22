<?php

declare(strict_types=1);

namespace App\Modules\Reports\Support;

use App\Modules\Access\Models\User;
use App\Modules\Reports\Enums\ReportKey;
use App\Modules\Reports\Reports\ActivityRecordsReport;
use App\Modules\Reports\Reports\CapaLog;
use App\Modules\Reports\Reports\ComplianceByStandard;
use App\Modules\Reports\Reports\FindingsRegister;
use App\Modules\Reports\Reports\Report;

/**
 * Resolves a {@see ReportKey} to its concrete {@see Report}, pre-scoped to the viewing user's
 * departments (admin = all → null; everyone else = their `user_departments`, defaulting to `[0]` so
 * an unscoped user matches nothing — the same guard the Findings index uses). Centralizing the
 * scope decision here keeps every register's department isolation identical (AC-6).
 */
final class ReportFactory
{
    public function make(ReportKey $key, User $user): Report
    {
        $deptIds = $user->isAdmin() ? null : ($user->departmentIds() ?: [0]);

        return match ($key) {
            ReportKey::FindingsRegister => new FindingsRegister($deptIds),
            ReportKey::CapaLog => new CapaLog($deptIds),
            ReportKey::ComplianceByStandard => new ComplianceByStandard($deptIds),
            ReportKey::ActivityRecords => new ActivityRecordsReport($deptIds),
        };
    }
}
