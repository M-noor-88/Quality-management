<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\Process;

/**
 * Updates a process (name/code/department). Audited via LogsActivity.
 *
 * @param  array<string, mixed>  $attributes
 */
final class UpdateProcessAction
{
    public function execute(Process $process, array $attributes): Process
    {
        $process->update($attributes);

        return $process;
    }
}
