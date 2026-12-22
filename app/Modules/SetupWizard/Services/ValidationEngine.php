<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Services;

use App\Modules\Access\Models\Department;
use App\Modules\Analytics\Models\WidgetSource;
use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\SetupWizard\Enums\WarningCode;
use App\Modules\SetupWizard\Support\Warning;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use Illuminate\Support\Facades\DB;

/**
 * Inspects the system the admin has assembled and reports gaps as **warnings only** (R9/D5):
 * activities without fields, activities whose department has no users, processes without
 * activities, and so on. Warnings inform the Review step; they never block "Activate System".
 *
 * All reads run on the default connection, which inside a tenant request points at that tenant's
 * schema — so the engine is implicitly scoped to one org (AC-5).
 */
final class ValidationEngine
{
    /**
     * @return list<Warning>
     */
    public function validate(): array
    {
        /** @var list<Warning> $warnings */
        $warnings = [];

        $managementSystems = ManagementSystem::query()->orderBy('name')->get();
        $departments = Department::query()->get();
        $processes = Process::query()->orderBy('name')->get();
        $activities = Activity::query()->orderBy('name')->get();

        if ($managementSystems->isEmpty()) {
            $warnings[] = new Warning(WarningCode::NoManagementSystems, 'No management systems defined yet.');
        }

        if ($departments->isEmpty()) {
            $warnings[] = new Warning(WarningCode::NoDepartments, 'No departments defined yet.');
        }

        $processMsIds = $processes->pluck('management_system_id')->flip();
        $activityProcessIds = $activities->pluck('process_id')->flip();
        $deptByProcess = $processes->pluck('department_id', 'id');

        // Membership sets (flip → O(1) isset checks).
        $activityIdsWithFields = array_flip(Field::query()->distinct()->pluck('activity_id')->all());
        $deptIdsWithUsers = array_flip(DB::table('user_departments')->distinct()->pluck('department_id')->all());
        $chartedActivityIds = $this->chartedActivityIds();

        foreach ($managementSystems as $ms) {
            if (! $processMsIds->has($ms->id)) {
                $warnings[] = new Warning(
                    WarningCode::ManagementSystemWithoutProcesses,
                    "Management system \"{$ms->name}\" has no processes.",
                    $ms->name,
                );
            }
        }

        foreach ($processes as $process) {
            if (! $activityProcessIds->has($process->id)) {
                $warnings[] = new Warning(
                    WarningCode::ProcessWithoutActivities,
                    "Process \"{$process->name}\" has no activities.",
                    $process->name,
                );
            }
        }

        foreach ($activities as $activity) {
            if (! isset($activityIdsWithFields[$activity->id])) {
                $warnings[] = new Warning(
                    WarningCode::ActivityWithoutFields,
                    "Activity \"{$activity->name}\" has no fields.",
                    $activity->name,
                );
            }

            $departmentId = $deptByProcess->get($activity->process_id);
            if ($departmentId === null || ! isset($deptIdsWithUsers[$departmentId])) {
                $warnings[] = new Warning(
                    WarningCode::ActivityWithoutUsers,
                    "Activity \"{$activity->name}\" has no users in its department.",
                    $activity->name,
                );
            }

            if (! isset($chartedActivityIds[$activity->id])) {
                $warnings[] = new Warning(
                    WarningCode::ActivityNotCharted,
                    "Activity \"{$activity->name}\" is not used in any chart.",
                    $activity->name,
                );
            }
        }

        return $warnings;
    }

    /**
     * The set of activity ids referenced by any widget source — through a raw field or a calculated
     * field. Used to flag activities whose data never reaches a dashboard.
     *
     * @return array<int, int>
     */
    private function chartedActivityIds(): array
    {
        $fieldIds = WidgetSource::query()->whereNotNull('source_field_id')->pluck('source_field_id');
        $calcIds = WidgetSource::query()->whereNotNull('source_calculated_field_id')->pluck('source_calculated_field_id');

        $fromFields = Field::query()->whereIn('id', $fieldIds)->pluck('activity_id');
        $fromCalcs = CalculatedField::query()->whereIn('id', $calcIds)->pluck('activity_id');

        return array_flip($fromFields->merge($fromCalcs)->unique()->values()->all());
    }
}
