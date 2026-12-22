<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * The platform-staff actions recorded in `platform_audit_logs.action` (ERD §4.6):
 * dashboard visits (R3.1), the account-state lifecycle (R28), and consultant consultation —
 * assignment changes and read-only client entries (Sprint 17, R3.1).
 *
 * The last two are **account-scoped**: a staff member acting on their own Console account rather
 * than on a client, so they carry no `tenant_id`. `tenantless()` names that set, because the
 * activity feed renders "<actor> <verb> <organization>" and a null tenant there would otherwise
 * print "changed their Console password an organization".
 */
enum PlatformAuditAction: string
{
    case CreatedTenant = 'created_tenant';
    case CreatedAdmin = 'created_admin';
    case VisitedDashboard = 'visited_dashboard';
    case SuspendedTenant = 'suspended_tenant';
    case ActivatedTenant = 'activated_tenant';
    case ArchivedTenant = 'archived_tenant';
    case ResetPassword = 'reset_password';
    case AssignedConsultant = 'assigned_consultant';
    case UnassignedConsultant = 'unassigned_consultant';
    case OpenedConsultation = 'opened_consultation';

    // Account-scoped (Settings, /settings) — no tenant is involved.
    case ChangedPassword = 'changed_password';
    case UpdatedProfile = 'updated_profile';

    /**
     * Actions that are about the staff member's own account and never reference a client.
     *
     * @return list<self>
     */
    public static function tenantless(): array
    {
        return [self::ChangedPassword, self::UpdatedProfile];
    }
}
