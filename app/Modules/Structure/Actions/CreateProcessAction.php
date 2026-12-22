<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Process;

/**
 * Creates a process at the intersection of a management system and a department (D8 — both
 * required, enforced by StoreProcessRequest). Appends within its (management_system,
 * department) sibling group. Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class CreateProcessAction
{
    public function execute(array $attributes): Process
    {
        $attributes['sort_order'] = (int) Process::query()
            ->where('management_system_id', $attributes['management_system_id'])
            ->where('department_id', $attributes['department_id'])
            ->max('sort_order') + 1;

        return Process::query()->create($attributes);
    }
}
