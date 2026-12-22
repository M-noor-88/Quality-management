<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Activity;

/**
 * Creates an activity under a process, appended at the end of its siblings. Audited via
 * LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class CreateActivityAction
{
    public function execute(array $attributes): Activity
    {
        $attributes['sort_order'] = (int) Activity::query()
            ->where('process_id', $attributes['process_id'])
            ->max('sort_order') + 1;

        return Activity::query()->create($attributes);
    }
}
