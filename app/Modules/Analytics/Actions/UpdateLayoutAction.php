<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Services\DashboardLayoutManager;

/**
 * Persists a dashboard's whole grid layout in one batch — the client debounces drag/resize then
 * sends the full {x,y,w,h} set (Design §11.3 "save the layout with debounce"). Thin wrapper over
 * DashboardLayoutManager so the controller stays lean and every caller gets the same transactional
 * save with foreign-row safety.
 */
final class UpdateLayoutAction
{
    public function __construct(private readonly DashboardLayoutManager $layout) {}

    /**
     * @param  list<array{widget_id: int, x: int, y: int, w: int, h: int}>  $layout
     */
    public function execute(Dashboard $dashboard, array $layout): void
    {
        $this->layout->saveLayout($dashboard, $layout);
    }
}
