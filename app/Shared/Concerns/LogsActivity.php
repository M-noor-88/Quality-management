<?php

declare(strict_types=1);

namespace App\Shared\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity as SpatieLogsActivity;

/**
 * Shared audit concern (cross-cutting from Sprint 3). Wraps spatie/laravel-activitylog
 * with QMS defaults: log the model's fillable attributes, only when they actually change,
 * never an empty log, under a per-model log name. spatie's `Activity` writes to the default
 * connection, so inside a tenant request the row lands in that tenant's `activity_log`.
 *
 * Apply to any sensitive model: `use App\Shared\Concerns\LogsActivity;`.
 */
trait LogsActivity
{
    use SpatieLogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(class_basename(static::class));
    }
}
