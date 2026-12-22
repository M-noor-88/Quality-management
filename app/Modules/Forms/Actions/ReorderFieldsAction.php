<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Forms\Models\Field;

/**
 * Persists a drag-reordering of fields within one activity. Scoped to that activity; foreign
 * IDs are ignored and gaps are packed (Arch §11.3, via the Reorderable concern).
 *
 * @param  list<int>  $orderedIds
 */
final class ReorderFieldsAction
{
    public function execute(int $activityId, array $orderedIds): void
    {
        Field::reorder($orderedIds, ['activity_id' => $activityId]);
    }
}
