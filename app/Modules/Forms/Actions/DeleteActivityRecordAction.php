<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Evidence\Actions\ArchiveEvidenceAction;
use App\Modules\Forms\Events\ActivityRecordStored;
use App\Modules\Forms\Models\ActivityRecord;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an activity record. Per R13 the record's evidence is archived (not deleted) first:
 * `archived_at` is stamped and the files are detached. The record delete then cascades its
 * field values away; the evidence rows and on-disk files survive.
 */
final class DeleteActivityRecordAction
{
    public function __construct(private readonly ArchiveEvidenceAction $archive) {}

    public function execute(ActivityRecord $record): void
    {
        $activityId = $record->activity_id;

        DB::transaction(function () use ($record): void {
            $this->archive->forRecord($record);
            $record->delete();
        });

        // Deleting a record changes aggregates too — invalidate dependent widget caches (Arch §12).
        ActivityRecordStored::dispatch($activityId);
    }
}
