<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Activity;

/**
 * Persists a drag-reordering of activities within one process. Scoped to that process;
 * foreign IDs are ignored (Arch §11.3, via the Reorderable concern).
 *
 * @param  list<int>  $orderedIds
 */
final class ReorderActivityAction
{
    public function execute(int $processId, array $orderedIds): void
    {
        Activity::reorder($orderedIds, ['process_id' => $processId]);
    }
}
