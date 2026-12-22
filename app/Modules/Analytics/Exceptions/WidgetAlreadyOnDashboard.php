<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Exceptions;

use RuntimeException;

/**
 * A widget can't be placed on the same dashboard twice (UNIQUE(dashboard_id, widget_id), ERD
 * §5.E). DashboardLayoutManager throws this instead of letting the UNIQUE constraint fail; the
 * controller maps it to a redirect-back validation error.
 */
final class WidgetAlreadyOnDashboard extends RuntimeException
{
    public static function make(int $widgetId): self
    {
        return new self("Widget {$widgetId} is already on this dashboard.");
    }
}
