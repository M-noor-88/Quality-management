<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\ManagementSystem;

/**
 * Updates a management system's descriptive fields (status changes go through
 * ArchiveManagementSystemAction). Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class UpdateManagementSystemAction
{
    public function execute(ManagementSystem $managementSystem, array $attributes): ManagementSystem
    {
        $managementSystem->update($attributes);

        return $managementSystem;
    }
}
