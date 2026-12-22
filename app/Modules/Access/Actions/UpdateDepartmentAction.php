<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\Department;

/**
 * Updates a department. Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class UpdateDepartmentAction
{
    public function execute(Department $department, array $attributes): Department
    {
        $department->update($attributes);

        return $department;
    }
}
