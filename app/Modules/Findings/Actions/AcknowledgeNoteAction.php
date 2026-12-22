<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\NoteStatus;
use App\Modules\Findings\Models\ConsultationNote;
use Illuminate\Support\Carbon;

/**
 * An Org Admin/Manager acknowledges a consultation note — stamping who reviewed it and when
 * (ERD §5.F). Idempotent: an already-acknowledged note is left untouched (so the original
 * reviewer + timestamp are never overwritten).
 */
final class AcknowledgeNoteAction
{
    public function execute(ConsultationNote $note, User $user): ConsultationNote
    {
        if ($note->status === NoteStatus::Acknowledged) {
            return $note;
        }

        $note->update([
            'status' => NoteStatus::Acknowledged,
            'acknowledged_by' => $user->id,
            'acknowledged_at' => Carbon::now(),
        ]);

        return $note;
    }
}
