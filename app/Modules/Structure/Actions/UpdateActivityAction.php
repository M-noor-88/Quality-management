<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Activity;

/**
 * Updates an activity (name/code). Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class UpdateActivityAction
{
    public function execute(Activity $activity, array $attributes): Activity
    {
        $activity->update($attributes);

        return $activity;
    }
}
