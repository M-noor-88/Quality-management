<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\ManagementSystem;

/**
 * Creates a management system / standard (Wizard Step 1a). Auto-assigns the next sort_order
 * so new standards append to the list. Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class CreateManagementSystemAction
{
    public function execute(array $attributes): ManagementSystem
    {
        $attributes['sort_order'] = (int) ManagementSystem::query()->max('sort_order') + 1;

        return ManagementSystem::query()->create($attributes);
    }
}
