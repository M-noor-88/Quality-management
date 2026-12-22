<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Forms\Models\Field;
use Illuminate\Support\Facades\DB;

/**
 * Hard-deletes a field (its values cascade at the DB level — ERD §7; scenario 9 confirms
 * with the user when data exists). Re-packs the remaining fields' `sort_order` so the delete
 * leaves no gap. Audited via LogsActivity.
 */
final class DeleteFieldAction
{
    public function execute(Field $field): void
    {
        DB::transaction(function () use ($field): void {
            $activityId = $field->activity_id;
            $field->delete();

            $remaining = Field::query()
                ->where('activity_id', $activityId)
                ->orderBy('sort_order')->orderBy('id')
                ->pluck('id')->all();

            Field::reorder($remaining, ['activity_id' => $activityId]);
        });
    }
}
