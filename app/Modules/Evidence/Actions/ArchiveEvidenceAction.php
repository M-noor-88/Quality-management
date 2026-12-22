<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Actions;

use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;

/**
 * Archive-not-delete (R13): when an owner is removed, its evidence files are stamped
 * `archived_at` and detached (FK nulled) — the rows and on-disk files are kept. The cascade
 * that deletes the owner would null the FK anyway; we stamp the timestamp first so the file is
 * marked archived rather than silently orphaned.
 */
final class ArchiveEvidenceAction
{
    /**
     * Archive every live evidence file owned by a record (via its field values or directly).
     */
    public function forRecord(ActivityRecord $record): int
    {
        $fieldValueIds = $record->fieldValues()->pluck('id')->all();

        return EvidenceFile::query()
            ->whereNull('archived_at')
            ->where(function ($query) use ($fieldValueIds, $record): void {
                $query->whereIn('field_value_id', $fieldValueIds)
                    ->orWhere('activity_record_id', $record->id);
            })
            ->update(['archived_at' => now(), 'field_value_id' => null, 'activity_record_id' => null]);
    }

    /**
     * Archive every live evidence file attached to a single field value.
     */
    public function forFieldValue(FieldValue $fieldValue): int
    {
        return EvidenceFile::query()
            ->where('field_value_id', $fieldValue->id)
            ->whereNull('archived_at')
            ->update(['archived_at' => now(), 'field_value_id' => null]);
    }
}
