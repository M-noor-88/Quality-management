<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Enums;

/**
 * The validation-engine warning kinds surfaced on Step 6 (R-8 — no magic strings). Every one is
 * advisory only: warnings inform the admin, they NEVER block activation (R9/D5).
 */
enum WarningCode: string
{
    case NoManagementSystems = 'no_management_systems';
    case NoDepartments = 'no_departments';
    case ManagementSystemWithoutProcesses = 'management_system_without_processes';
    case ProcessWithoutActivities = 'process_without_activities';
    case ActivityWithoutFields = 'activity_without_fields';
    case ActivityWithoutUsers = 'activity_without_users';
    case ActivityNotCharted = 'activity_not_charted';
}
