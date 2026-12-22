<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\Department;

/**
 * Creates a department (Wizard Step 1b). Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class CreateDepartmentAction
{
    public function execute(array $attributes): Department
    {
        return Department::query()->create($attributes);
    }
}
