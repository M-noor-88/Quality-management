<?php

declare(strict_types=1);

namespace App\Modules\Forms\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Structure\Models\Activity;

/**
 * Data-entry authorization = permission × department scope (D1). The scoping department is the
 * one that owns the record's activity (process.department_id). `admin` bypasses via before().
 *
 *   viewActivity → `view`     in the activity's department
 *   create       → `add`      in the activity's department
 *   update       → `edit`     in scope, OR `edit_own` in scope on a record you created
 *   delete       → `delete`   in scope
 *
 * These are server-side gates (R-4) — the UI only mirrors them.
 */
final class ActivityRecordPolicy
{
    public function __construct(private readonly RbacGate $gate) {}

    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewActivity(User $user, Activity $activity): bool
    {
        return $this->gate->allows($user, 'view', $this->department($activity));
    }

    public function create(User $user, Activity $activity): bool
    {
        return $this->gate->allows($user, 'add', $this->department($activity));
    }

    public function update(User $user, ActivityRecord $record): bool
    {
        $department = $this->department($record->activity);

        if ($this->gate->allows($user, 'edit', $department)) {
            return true;
        }

        return $record->created_by === $user->id
            && $this->gate->allows($user, 'edit_own', $department);
    }

    public function delete(User $user, ActivityRecord $record): bool
    {
        return $this->gate->allows($user, 'delete', $this->department($record->activity));
    }

    private function department(Activity $activity): int
    {
        return (int) $activity->process->department_id;
    }
}
