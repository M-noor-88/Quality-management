<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Models\Widget;

/**
 * Hard-deletes a widget (D7 — no soft deletes). Its dashboard placements cascade away via the FK.
 * Audited via LogsActivity on the model.
 */
final class DeleteWidgetAction
{
    public function execute(Widget $widget): void
    {
        $widget->delete();
    }
}
