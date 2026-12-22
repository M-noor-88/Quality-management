<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Enums\MsStatus;
use App\Modules\Structure\Models\ManagementSystem;

/**
 * Sets a management system's lifecycle status — archive a retired standard, or restore it.
 * Archiving keeps the tree and history intact (never a hard delete from the UI, D8/R11).
 * Audited via LogsActivity.
 */
final class ArchiveManagementSystemAction
{
    public function execute(ManagementSystem $managementSystem, MsStatus $status = MsStatus::Archived): ManagementSystem
    {
        $managementSystem->update(['status' => $status]);

        return $managementSystem;
    }
}
