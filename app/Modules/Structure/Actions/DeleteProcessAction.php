<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Process;

/**
 * Hard-deletes a process; its activities (and their fields, later sprints) cascade at the DB
 * level (ERD §7). UI double-confirms when data exists (R11). Audited via LogsActivity.
 */
final class DeleteProcessAction
{
    public function execute(Process $process): void
    {
        $process->delete();
    }
}
