<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Activity;

/**
 * Hard-deletes an activity (its fields/records cascade in later sprints, ERD §7). UI
 * double-confirms when data exists (R11). Audited via LogsActivity.
 */
final class DeleteActivityAction
{
    public function execute(Activity $activity): void
    {
        $activity->delete();
    }
}
