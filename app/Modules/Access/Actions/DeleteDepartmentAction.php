<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\Department;

/**
 * Hard-deletes a department (D-convention). `user_departments` rows cascade; `manager_id`
 * on this department is gone with the row. Audited via LogsActivity.
 */
final class DeleteDepartmentAction
{
    public function execute(Department $department): void
    {
        $department->delete();
    }
}
