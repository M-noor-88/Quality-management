<?php

declare(strict_types=1);

namespace App\Modules\Reports\Enums;

use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Forms\Enums\RecordStatus;

/**
 * The fixed set of structured registers an ISO auditor expects (Sprint 18, decision C2). A *fixed*
 * catalog — the advanced/custom report builder stays Phase 2 (§16.2). Each key carries its label,
 * description and the status-filter options appropriate to that register (R-8 — no magic strings;
 * the route binds this enum so an unknown key 404s before any query runs).
 */
enum ReportKey: string
{
    case FindingsRegister = 'findings_register';
    case CapaLog = 'capa_log';
    case ComplianceByStandard = 'compliance_by_standard';
    case ActivityRecords = 'activity_records';

    public function label(): string
    {
        return match ($this) {
            self::FindingsRegister => 'Findings Register',
            self::CapaLog => 'Corrective Action Log',
            self::ComplianceByStandard => 'Compliance by Standard',
            self::ActivityRecords => 'Activity Records',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FindingsRegister => 'Every non-conformity with its severity, status, owner and SLA due date.',
            self::CapaLog => 'Corrective actions across all findings — root cause, owner, and verification.',
            self::ComplianceByStandard => 'Open / closed / overdue findings and closure rate for each management system.',
            self::ActivityRecords => 'Submitted activity records and their report-flagged field values for a period.',
        };
    }

    /**
     * Status-filter options for this register, as `value => label` (empty when the register is an
     * aggregate with no per-row status — e.g. Compliance by Standard).
     *
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return match ($this) {
            self::FindingsRegister => self::optionsFrom(FindingStatus::cases()),
            self::CapaLog => self::optionsFrom(ActionStatus::cases()),
            self::ActivityRecords => self::optionsFrom(RecordStatus::cases()),
            self::ComplianceByStandard => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $k): string => $k->value, self::cases());
    }

    /**
     * @param  array<int, FindingStatus|ActionStatus|RecordStatus>  $cases
     * @return array<string, string>
     */
    private static function optionsFrom(array $cases): array
    {
        $options = [];
        foreach ($cases as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
