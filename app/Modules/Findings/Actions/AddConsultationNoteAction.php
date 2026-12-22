<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Findings\Enums\NoteStatus;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Structure\Models\ManagementSystem;

/**
 * Records an org-level consultation note left by a consultant (ERD §5.F). Runs inside the client's
 * tenant schema (`$tenant->run(...)`). The author is a central consultant, so the name is cached
 * and the id un-FK'd. An optional management-system scope is validated here (it may not exist /
 * may have been archived) and silently dropped to null rather than tripping the FK.
 */
final class AddConsultationNoteAction
{
    public function execute(
        int $authorId,
        string $authorName,
        string $title,
        string $body,
        ?int $managementSystemId = null,
    ): ConsultationNote {
        if ($managementSystemId !== null && ! ManagementSystem::query()->whereKey($managementSystemId)->exists()) {
            $managementSystemId = null;
        }

        return ConsultationNote::query()->create([
            'management_system_id' => $managementSystemId,
            'title' => $title,
            'body' => $body,
            'author_id' => $authorId,
            'author_name' => $authorName,
            'status' => NoteStatus::Open,
        ]);
    }
}
