<?php

declare(strict_types=1);

namespace App\Modules\Audit\Providers;

use App\Shared\Providers\ModuleServiceProvider;

/**
 * Audit module (tenant + central): append-only activity log via
 * spatie/laravel-activitylog (R14). Concern lands Sprint 3, viewer Sprint 12.
 */
class AuditServiceProvider extends ModuleServiceProvider {}
