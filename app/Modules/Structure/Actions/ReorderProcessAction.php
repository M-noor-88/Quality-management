<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Process;

/**
 * Persists a drag-reordering of processes within one (management system × department) group.
 * Scoped so the batch can only touch that group's siblings; foreign IDs are ignored
 * (Arch §11.3, via the Reorderable concern).
 *
 * @param  list<int>  $orderedIds
 */
final class ReorderProcessAction
{
    public function execute(int $managementSystemId, int $departmentId, array $orderedIds): void
    {
        Process::reorder($orderedIds, [
            'management_system_id' => $managementSystemId,
            'department_id' => $departmentId,
        ]);
    }
}
