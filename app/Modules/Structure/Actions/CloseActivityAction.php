<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Enums\ActivityStatus;
use App\Modules\Structure\Models\Activity;

/**
 * Toggles an activity's lifecycle status — close it (stops future data entry) or reopen it.
 * Audited via LogsActivity.
 */
final class CloseActivityAction
{
    public function execute(Activity $activity, ActivityStatus $status = ActivityStatus::Closed): Activity
    {
        $activity->update(['status' => $status]);

        return $activity;
    }
}
